"""Stage the R13 Windows setup from a local copy of the clean offline runtime."""
from __future__ import annotations

import argparse
import hashlib
import json
from pathlib import Path, PurePosixPath
import shutil
import tarfile

RUNTIME_SHA256 = "5338b7564982eade7db43e285424086b3f5c45d68696db2baac2a0286c9a472e"
FILES = (
    "Backup.cmd", "Restore.cmd", "Start.ps1", "Install.ps1", "Guards.ps1",
    "StoreTools.ps1", "extra.sql", "php.tail",
)


def stage(runtime: Path, destination: Path) -> None:
    tools = Path(__file__).resolve().parent
    source = tools.parents[1] / "app"
    manifest = json.loads((tools / "manifest.json").read_text(encoding="utf-8"))
    if not runtime.is_file():
        raise ValueError("Expected the R13 build input runtime.tgz")
    with runtime.open("rb") as stream:
        if hashlib.file_digest(stream, "sha256").hexdigest() != RUNTIME_SHA256:
            raise ValueError("Runtime differs from the pinned distribution")
        stream.seek(0)
        destination.mkdir(parents=True, exist_ok=False)
        with tarfile.open(fileobj=stream, mode="r:gz") as files:
            files.extractall(destination, filter="data")
    for filename in FILES:
        shutil.copyfile(tools / filename, destination / filename)
    for item in manifest:
        part = PurePosixPath(item["file"])
        if part.is_absolute() or ".." in part.parts or "\\" in item["file"] or ":" in item["file"]:
            raise ValueError("Expected a relative application path")
        payload = (source / part).read_bytes()
        if part.suffix == ".php":
            payload = payload.replace(b"\r\n", b"\n")
        if hashlib.sha256(payload).hexdigest() != item["new"]:
            raise ValueError(f"Release file does not match the manifest: {part}")
        output = destination / "Units" / part
        output.parent.mkdir(parents=True, exist_ok=True)
        output.write_bytes(payload)
    shutil.copyfile(tools / "manifest.json", destination / "Units/manifest.json")
    print(f"Verified and staged {len(manifest)} application files in {destination}")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("runtime", type=Path)
    parser.add_argument("destination", type=Path)
    args = parser.parse_args()
    stage(args.runtime, args.destination)
