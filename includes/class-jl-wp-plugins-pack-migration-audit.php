<?php
if (!defined('ABSPATH')) exit;

final class JL_WP_Plugins_Pack_Migration_Audit {
    public function __construct() {
        add_action('admin_menu', function () {
            add_management_page('Migration Audit', 'JL Migration Audit', 'manage_options', 'jl-migration-audit', [$this, 'page']);
        });
        if (defined('WP_CLI') && WP_CLI) {
            WP_CLI::add_command('jl migration-audit', [$this, 'cli'], [
                'shortdesc' => 'Stream a read-only CSV audit of published posts.',
                'synopsis' => '[--source-host=<hostname>] [--check-http]',
            ]);
        }
    }

    private function references($post) {
        $rows = [];
        $add = static function ($value, $kind) use (&$rows) {
            if (!is_string($value)) return;
            $value = trim($value);
            if ($value === '' || $value[0] === '#' || preg_match('~^(?!https?:)[a-z][a-z0-9+.-]*:~i', $value)) return;
            $rows[$kind . "\n" . $value] = [$value, $kind];
        };
        $html = new WP_HTML_Tag_Processor($post->post_content);
        while ($html->next_tag()) {
            $tag = $html->get_tag();
            if (in_array($tag, ['A', 'AREA'], true)) $add($html->get_attribute('href'), 'Link');
            if (in_array($tag, ['IMG', 'SOURCE', 'VIDEO', 'AUDIO', 'TRACK', 'IFRAME'], true)) {
                foreach (['src', 'data-src', 'poster'] as $attribute) $add($html->get_attribute($attribute), 'Media');
                foreach (['srcset', 'data-srcset'] as $attribute) {
                    $set = $html->get_attribute($attribute);
                    if (!is_string($set) || preg_match('~(?:^|[\s,])data:~i', $set)) continue;
                    foreach (explode(',', $set) as $candidate) {
                        $parts = preg_split('/\s+/', trim($candidate));
                        $add($parts[0], 'Media variant');
                    }
                }
            }
        }
        $id = get_post_thumbnail_id($post);
        if ($id) {
            $url = wp_get_attachment_url($id);
            if (!$url) $rows['missing-featured'] = ['', 'Missing featured attachment'];
            else $add($url, 'Featured image');
            $metadata = wp_get_attachment_metadata($id);
            foreach ((array) ($metadata['sizes'] ?? []) as $size) {
                if (!empty($size['file']) && $url) $add(trailingslashit(dirname($url)) . $size['file'], 'Featured image variant');
            }
        }
        return array_values($rows);
    }

    private function inspect($ref, $base, $source_host, $http) {
        [$raw, $kind] = $ref;
        if ($kind === 'Missing featured attachment') return ['Featured attachment is missing', '', ''];
        $parts = wp_parse_url($raw);
        if ($parts === false) return ['Invalid URL', '', ''];
        $absolute = isset($parts['host']);
        $resolved = WP_Http::make_absolute_url($raw, $base);
        $site = wp_parse_url(home_url('/'));
        $target = wp_parse_url($resolved);
        if (!$target || empty($target['host']) || !in_array(strtolower($target['scheme'] ?? ''), ['http', 'https'], true) ||
            isset($target['user']) || isset($target['pass'])) return ['Invalid or unsupported URL', '', ''];
        $host = strtolower($target['host']);
        $local = $host === strtolower($site['host']) || ($source_host !== '' && $host === $source_host);
        $other_origin = $local && $host !== strtolower($site['host']);
        $label = $local ? ($absolute ? ($other_origin ? 'Absolute internal link points to source host' : 'Absolute internal URL') : 'Relative internal URL') : 'External URL';
        $candidate = $resolved;
        $missing_upload = '';
        if ($local) {
            $origin = $site['scheme'] . '://' . $site['host'] . (isset($site['port']) ? ':' . $site['port'] : '');
            $candidate = $origin . ($target['path'] ?? '/') . (isset($target['query']) ? '?' . $target['query'] : '');
            $uploads = wp_get_upload_dir();
            $upload_path = rtrim((string) wp_parse_url($uploads['baseurl'], PHP_URL_PATH), '/') . '/';
            $url_path = $target['path'] ?? '/';
            if ($upload_path !== '/' && strpos($url_path, $upload_path) === 0) {
                $relative = rawurldecode(substr($url_path, strlen($upload_path)));
                if ($relative === '' || preg_match('~[\x00-\x1f\\\\]|(?:^|/)\.{1,2}(?:/|$)~', $relative)) {
                    return [$label, $candidate, 'Unsafe or invalid upload path'];
                }
                $root = realpath($uploads['basedir']);
                $file = $root === false ? false : realpath($root . DIRECTORY_SEPARATOR . $relative);
                if ($file && strpos($file, $root . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
                    return [$label, $candidate, 'File present on this installation; HTTP not tested'];
                }
                $missing_upload = 'File missing from local uploads; ';
                if (!$http) return [$label, $candidate, $missing_upload . 'CDN/offload not checked'];
            }
        }
        if (!$http) return [$label, $candidate, 'HTTP not checked'];
        // Safe WordPress transport checks URL and DNS. Do not follow redirects or send cookies.
        $candidate = explode('#', $candidate, 2)[0];
        $response = wp_safe_remote_head($candidate, ['timeout' => 3, 'redirection' => 0, 'limit_response_size' => 1024]);
        if (is_wp_error($response)) return [$label, $candidate, $missing_upload . 'Not verified: ' . $response->get_error_code()];
        $status = (int) wp_remote_retrieve_response_code($response);
        if ($status === 404 || $status === 410) return [$label, $candidate, $missing_upload . 'Broken: HTTP ' . $status];
        if ($status >= 200 && $status < 300) return [$label, $candidate, $missing_upload . 'Responded: HTTP ' . $status];
        return [$label, $candidate, $missing_upload . 'Review: HTTP ' . $status];
    }

    private function source_host($value) {
        $value = strtolower(trim((string) $value));
        return filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) ? $value : '';
    }

    public function cli($args, $options) {
        $source = $this->source_host($options['source-host'] ?? '');
        if (!empty($options['source-host']) && !$source) WP_CLI::error('Use a hostname without scheme or path.');
        $http = isset($options['check-http']);
        $out = fopen('php://stdout', 'w');
        $row = static function ($fields) use ($out) {
            fputcsv($out, array_map(static function ($v) {
                return preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', (string) $v) ? "'" . $v : $v;
            }, $fields), ',', '"', '');
        };
        $row(['Post slug', 'Post path', 'Post title', 'Reference type', 'Stored URL', 'Classification', 'URL checked', 'Result']);
        for ($page = 1; ; $page++) {
            $posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 100, 'paged' => $page, 'orderby' => 'ID', 'order' => 'ASC']);
            foreach ($posts as $post) {
                $base = get_permalink($post);
                $refs = $this->references($post);
                if (!$refs) $row([$post->post_name, wp_parse_url($base, PHP_URL_PATH), $post->post_title, '', '', '', '', 'No stored references found']);
                foreach ($refs as $ref) $row(array_merge([$post->post_name, wp_parse_url($base, PHP_URL_PATH), $post->post_title], $ref, $this->inspect($ref, $base, $source, $http)));
            }
            if (count($posts) < 100) break;
        }
        fclose($out);
    }

    public function page() {
        if (!current_user_can('manage_options')) wp_die('Access denied.');
        $source = $this->source_host(isset($_GET['source_host']) && is_string($_GET['source_host']) ? wp_unslash($_GET['source_host']) : '');
        $post_page = max(1, isset($_GET['post_page']) && is_scalar($_GET['post_page']) ? absint($_GET['post_page']) : 1);
        $ref_page = max(1, isset($_GET['ref_page']) && is_scalar($_GET['ref_page']) ? absint($_GET['ref_page']) : 1);
        $args = ['page' => 'jl-migration-audit', 'source_host' => $source, 'jl_scan' => 1];
        $http = isset($_GET['check_http']);
        if ($http) $args['check_http'] = 1;

        echo '<div class="wrap"><h1>JL Migration Audit</h1><p>Read-only report of stored references in published posts. Use the same source hostname on both installations. For staging, set a distinct home URL pointing to the VPS; otherwise HTTP will still test your live site. HTTP checks are optional and limited to this page.</p>
        <form method="get"><input type="hidden" name="page" value="jl-migration-audit"><input type="hidden" name="jl_scan" value="1">';
        wp_nonce_field('jl_migration_audit', '_wpnonce', false);
        echo '<p><label for="jl-source-host">Source hostname (e.g. example.com)</label><br><input class="regular-text" id="jl-source-host" name="source_host" value="' . esc_attr($source) . '"></p><p><label><input type="checkbox" name="check_http" value="1" ' . checked($http, true, false) . '> Check URL availability (sends HTTP requests)</label></p>';
        submit_button('Scan posts');
        echo '</form>';
        if (!isset($_GET['jl_scan'])) { echo '</div>'; return; }
        check_admin_referer('jl_migration_audit');
        $posts = new WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'paged' => $post_page, 'orderby' => 'ID', 'order' => 'ASC', 'ignore_sticky_posts' => true]);
        if (!$posts->posts) { echo '<p>No post on this page.</p></div>'; return; }
        $post = reset($posts->posts);
        $refs = $this->references($post);
        $size = $http ? 5 : 50;
        $nav = static function ($target, $label) use ($args) {
            return '<a class="button" href="' . esc_url(wp_nonce_url(add_query_arg(array_merge($args, $target), admin_url('tools.php')), 'jl_migration_audit')) . '">' . esc_html($label) . '</a> ';
        };
        echo '<h2>' . esc_html($post->post_title) . '</h2><p>Post ' . esc_html($post_page . ' of ' . $posts->max_num_pages . ' · ' . count($refs) . ' references') . '</p><p>';
        if ($post_page > 1) echo $nav(['post_page' => $post_page - 1], 'Previous post');
        if ($post_page < $posts->max_num_pages) echo $nav(['post_page' => $post_page + 1], 'Next post');
        if ($ref_page > 1) echo $nav(['post_page' => $post_page, 'ref_page' => $ref_page - 1], 'Previous references');
        if ($ref_page * $size < count($refs)) echo $nav(['post_page' => $post_page, 'ref_page' => $ref_page + 1], 'Next references');
        echo '</p><table class="widefat striped"><thead><tr><th>Stored URL</th><th>Type</th><th>Classification</th><th>URL checked</th><th>Result</th></tr></thead><tbody>';
        foreach (array_slice($refs, ($ref_page - 1) * $size, $size) as $ref) {
            $cells = array_merge($ref, $this->inspect($ref, get_permalink($post), $source, $http));
            echo '<tr><td>' . implode('</td><td>', array_map('esc_html', $cells)) . '</td></tr>';
        }
        echo '</tbody></table><p>For a full CSV, run <code>wp jl migration-audit --source-host=example.com</code> (add <code>--check-http</code> to check status codes).</p></div>';
    }
}
