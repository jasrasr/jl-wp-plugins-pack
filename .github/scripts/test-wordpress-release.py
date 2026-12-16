"""Test the release guard without touching a repository or release outside the fixture."""
import os
from pathlib import Path
import subprocess
import sys
import tempfile

GUARD = Path(__file__).with_name("wordpress-release.py").resolve()
PLUGIN = "jl-wp-plugins-pack.php"


def run(*args, **kwargs):
    return subprocess.run(args, check=True, text=True, capture_output=True, **kwargs).stdout.strip()


def write_version(version, constant=None, suffix=""):
    Path(PLUGIN).write_text(
        "<?php\n/**\n * Version: " + version + "\n */\ndefine('JL_WP_PLUGINS_PACK_VERSION', '"
        + (constant or version) + "');\n" + suffix, encoding="utf-8"
    )


def commit():
    run("git", "add", ".")
    run("git", "commit", "--quiet", "-m", "fixture")
    return run("git", "rev-parse", "HEAD")


def expect(expected, *args, environment=None):
    result = subprocess.run([sys.executable, str(GUARD), *args], capture_output=True,
                            text=True, env=environment, check=False)
    assert (result.returncode == 0) == expected, (args, result.stdout, result.stderr)


original = os.getcwd()
with tempfile.TemporaryDirectory() as tmp:
    os.chdir(tmp)
    try:
        run("git", "init", "--quiet", "-b", "main")
        run("git", "config", "user.email", "fixture@example.invalid")
        run("git", "config", "user.name", "Fixture")
        Path(".gitattributes").write_text("/.github/** export-ignore\n/.gitattributes export-ignore\n")
        write_version("1.5.9")
        base = commit()
        run("git", "tag", "v1.5.9")
        Path(".github").mkdir()
        Path(".github/test.md").write_text("Not packaged.")
        commit()
        expect(True, "pr", base)

        with tempfile.TemporaryDirectory() as binaries:
            fake = Path(binaries) / "gh"
            fake.write_text("#!/bin/sh\nprintf '%s\\n' '{\"isDraft\":false,\"isPrerelease\":false,\"assets\":[{\"name\":\"jl-wp-plugins-pack.zip\"}]}'\n")
            fake.chmod(0o755)
            output = str(Path(binaries) / "outputs")
            env = dict(os.environ, PATH=binaries + os.pathsep + os.environ["PATH"],
                       GITHUB_OUTPUT=output, GITHUB_REF_TYPE="branch", GITHUB_REF_NAME="main")
            expect(True, "publish", environment=env)
            assert Path(output).read_text().endswith("publish=false\n")

            write_version("1.5.9", suffix="// Changed installer contents.\n")
            commit()
            expect(False, "pr", base)
            expect(False, "publish", environment=env)

            write_version("1.5.10", "1.5.9")
            commit()
            expect(False, "pr", base)

            write_version("1.5.10")
            commit()
            expect(True, "pr", base)
            expect(True, "publish", environment=env)
            assert Path(output).read_text().endswith("publish=true\n")

            run("git", "tag", "v1.5.10")
            expect(False, "pr", base)
            expect(True, "publish", environment=env)
            assert Path(output).read_text().endswith("publish=false\n")
    finally:
        os.chdir(original)
print("Version guard fixture checks passed.")
