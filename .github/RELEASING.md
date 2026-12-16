# WordPress releases

When changing anything shipped in the installer, bump both the `Version` header and `JL_WP_PLUGINS_PACK_VERSION` in `jl-wp-plugins-pack.php`. Use a stable X.Y.Z greater than main and existing stable tags. The installer membership follows Git archive's export-ignore attributes: workflow and test files are excluded, but packaged docs such as README and CHANGELOG count. An unchanged installer does not require a bump.

Require the **Release version check** job for pull requests to main, and require branches be up to date before merge. If a merge queue is enabled, add its merge-group trigger before requiring the check there. An existing release with the same installer is an idempotent no-op; different installer files with a reused version fail the publisher. Do not move existing tags. Review GitHub Actions and the stable release with `jl-wp-plugins-pack.zip` before using **Tools → JL WP Updater → Check now** on staging.
