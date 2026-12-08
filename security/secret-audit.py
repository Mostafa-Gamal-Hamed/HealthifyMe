"""Limited Git blob scan: no raw matches, no secret values in public CI output."""
import re
import subprocess
import sys

def git(*args):
    return subprocess.check_output(["git", *args])

patterns = [
    re.compile(rb"(?:AKIA|ASIA)[A-Z0-9]{16}"),
    re.compile(rb"gh[pousr]_[A-Za-z0-9]{30,}"),
    re.compile(rb"github_pat_[A-Za-z0-9_]{40,}"),
    re.compile(rb"-----BEGIN (?:RSA |EC |OPENSSH |DSA |ENCRYPTED )?PRIVATE KEY-----"),
    re.compile(rb"(?m)^APP_KEY\s*=\s*base64:[A-Za-z0-9+/=]{40,}"),
    re.compile(rb"xox[baprs]-[0-9A-Za-z-]{20,}"),
]
def restricted(path):
    name = path.rsplit("/", 1)[-1].lower()
    return ((name == ".env" or name.startswith(".env.")) and name != ".env.example"
            or name in ("auth.json", "database.sqlite", "id_rsa", "id_ed25519")
            or name.endswith((".pem", ".pfx", ".p12", ".key", ".sqlite", ".sqlite3")))

def tree_paths():
    output = git("ls-tree", "-r", "-z", "HEAD")
    result = {}
    for entry in output.split(b"\0"):
        if not entry:
            continue
        header, path = entry.split(b"\t", 1)
        _, kind, oid = header.decode().split()
        if kind == "blob":
            result[oid] = path.decode(errors="replace")
    return result

current = tree_paths()
history = {}
for line in git("rev-list", "--objects", "--all", "HEAD").decode(errors="replace").splitlines():
    oid, _, path = line.partition(" ")
    history[oid] = path
all_objects = dict(history)
all_objects.update(current)
proc = subprocess.run(["git", "cat-file", "--batch-check=%(objectname) %(objecttype) %(objectsize)"],
                      input=("".join(oid + "\n" for oid in all_objects)).encode(),
                      stdout=subprocess.PIPE, check=True)
blobs = []
skipped = 0
for line in proc.stdout.decode().splitlines():
    fields = line.split()
    if len(fields) != 3 or fields[1] != "blob":
        continue
    if int(fields[2]) > 4 * 1024 * 1024:
        skipped += 1
        continue
    blobs.append(fields[0])
current_hits = 0
historical_hits = 0
checked = 0
for oid in blobs:
    raw = git("cat-file", "blob", oid)
    if b"\0" in raw[:8192]:
        continue
    checked += 1
    if any(pattern.search(raw) for pattern in patterns):
        if oid in current:
            current_hits += 1
        else:
            historical_hits += 1
current_restricted = sum(restricted(path) for path in current.values())
historical_restricted = sum(restricted(path) for oid, path in history.items() if oid not in current)
print(f"Secret audit: {checked} text blobs checked; {skipped} oversized objects skipped")
print(f"Current high-confidence pattern hits: {current_hits}; current restricted paths: {current_restricted}")
print(f"Historical-only pattern hits: {historical_hits}; historical restricted paths: {historical_restricted}")
print("Historical findings require private review and rotation; regex screening is not a complete secret audit.")
if current_hits or current_restricted:
    sys.exit(1)
