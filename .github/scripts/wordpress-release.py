"""Compare the files and modes actually included in the WordPress installer."""
import io
import json
import os
import re
import subprocess
import sys
import zipfile

PLUGIN = "jl-wp-plugins-pack.php"
ZIP = "jl-wp-plugins-pack.zip"
STABLE = r"(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)"


def git(*args):
    return subprocess.check_output(["git", *args])


def version(ref):
    source = git("show", f"{ref}:{PLUGIN}").decode()
    header = re.search(r"(?m)^\s*\*\s*Version:\s*([^\s]+)[ \t]*$", source)
    constant = re.search(r"(?m)^define\('JL_WP_PLUGINS_PACK_VERSION',\s*'([^']+)'\);", source)
    if not header or not constant or header[1] != constant[1] or not re.fullmatch(STABLE, header[1]):
        raise ValueError(f"{PLUGIN}: set the Version header and JL_WP_PLUGINS_PACK_VERSION to the same stable X.Y.Z version.")
    return tuple(map(int, header[1].split(".")))


def payload(ref):
    with zipfile.ZipFile(io.BytesIO(git("archive", "--format=zip", ref))) as archive:
        return {
            entry.filename: (entry.external_attr >> 16, archive.read(entry))
            for entry in archive.infolist() if not entry.is_dir()
        }


def newest_tag():
    tags = git("tag", "--list").decode().splitlines()
    return max((tuple(map(int, tag[1:].split("."))) for tag in tags
                if re.fullmatch("v" + STABLE, tag)), default=(0, 0, 0))


def current_release(tag):
    result = subprocess.run(["gh", "release", "view", tag, "--json", "isDraft,isPrerelease,assets"],
                            capture_output=True, text=True, check=False)
    if result.returncode:
        return False
    data = json.loads(result.stdout)
    if data["isDraft"] or data["isPrerelease"] or not any(a["name"] == ZIP for a in data["assets"]):
        raise ValueError(f"{tag} is not a stable release with {ZIP}. Inspect it before retrying.")
    return True


def main():
    candidate = version("HEAD")
    tag = "v" + ".".join(map(str, candidate))
    latest = newest_tag()
    if sys.argv[1] == "pr":
        base = sys.argv[2]
        if payload(base) == payload("HEAD"):
            print("No installer file changes. Version bump not required.")
        elif candidate <= max(version(base), latest):
            raise ValueError(f"{tag} does not advance the release. Bump both version fields above main and all existing stable tags.")
        else:
            print(f"{tag} advances the release version.")
        return

    ref_type, ref_name = os.environ["GITHUB_REF_TYPE"], os.environ["GITHUB_REF_NAME"]
    if (ref_type == "tag" and ref_name != tag) or (ref_type != "tag" and ref_name != "main"):
        raise ValueError("Release must run on main or on the tag matching the plugin version.")
    publish = True
    if tag in git("tag", "--list", tag).decode().splitlines():
        tagged = git("rev-parse", f"refs/tags/{tag}^{{commit}}")
        head = git("rev-parse", "HEAD")
        if tagged != head and payload(tag) != payload("HEAD"):
            raise ValueError(f"{tag} already points at different installer files. Bump both version fields; never move an existing tag.")
        if current_release(tag):
            publish = False
            print(f"{tag} already contains the same installer files; nothing to publish.")
        elif tagged != head:
            raise ValueError(f"{tag} is unpublished and points at another commit. Review the original tag/run before retrying.")
    if publish and ref_type != "tag" and candidate < latest:
        raise ValueError(f"{tag} is older than an existing tag. Bump both version fields before publishing.")
    with open(os.environ["GITHUB_OUTPUT"], "a", encoding="utf-8") as out:
        print(f"tag={tag}", f"publish={str(publish).lower()}", sep="\n", file=out)


if __name__ == "__main__":
    try:
        main()
    except (ValueError, subprocess.CalledProcessError) as exc:
        sys.exit(f"::error::{exc}")
