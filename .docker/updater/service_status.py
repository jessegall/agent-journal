"""The shared classifier of the updater's supervisor: one row for each configured service of the installation, from
the complete compose configuration and the complete container list.

A row names the service, whether it keeps running (service) or runs once (step, restart: no), and whether it is
healthy or failing. A failing row adds its code (missing, stopped, unhealthy or failed-step), the UTC time it was
first seen failing, the tries the supervisor made, whether they ran out and typed detail such as the exit status.
The supervisor's state folder keeps the first-seen time through its tries; a healthy service forgets it.
A malformed document or an unexpected state raises ProbeFailed, so no partial pass is published.
"""

import json
import re
from datetime import datetime, timezone
from pathlib import Path

SAFE_NAME = re.compile(r"^[A-Za-z0-9][A-Za-z0-9_.-]{0,62}$")
STATES = {"created", "running", "restarting", "removing", "paused", "exited", "dead"}
HEALTHS = {"", "starting", "healthy", "unhealthy"}


class ProbeFailed(Exception):
    """The configuration or the container list is not complete and well formed."""


def read_services(configured, containers, state, maximum):
    kinds = configured_kinds(Path(configured))
    found = listed_containers(Path(containers), kinds)
    now = datetime.now(timezone.utc).replace(microsecond=0)

    return [row_of(name, kind, found.get(name), Path(state), maximum, now) for name, kind in sorted(kinds.items())]


def configured_kinds(path):
    document = load_json(path.read_text(encoding="utf-8"))
    services = document.get("services") if isinstance(document, dict) else None
    if not isinstance(services, dict) or not services:
        raise ProbeFailed("the compose configuration names no services")

    kinds = {}
    for name, service in services.items():
        if not isinstance(name, str) or not SAFE_NAME.match(name) or not isinstance(service, dict):
            raise ProbeFailed("the compose configuration holds a service that cannot be named safely")
        kinds[name] = "step" if service.get("restart", "no") == "no" else "service"

    return kinds


def listed_containers(path, kinds):
    listed = path.read_text(encoding="utf-8").strip()
    rows = load_json(listed) if listed.startswith("[") else [load_json(line) for line in listed.splitlines() if line]
    if not isinstance(rows, list):
        raise ProbeFailed("the container list is not a list")

    found = {}
    for row in rows:
        container = checked_container(row)
        name = container["Service"]
        if name not in kinds:
            continue
        if name not in found or container["State"] == "running":
            found[name] = container

    return found


def checked_container(row):
    if not isinstance(row, dict):
        raise ProbeFailed("the container list holds a row that is not an object")
    service, status, health = row.get("Service"), row.get("State"), row.get("Health", "")
    exit_code = row.get("ExitCode", 0)
    if not isinstance(service, str) or status not in STATES or health not in HEALTHS:
        raise ProbeFailed("the container list holds an unexpected state")
    if not isinstance(exit_code, int) or isinstance(exit_code, bool):
        raise ProbeFailed("the container list holds an exit code that is not a number")

    return {"Service": service, "State": status, "Health": health, "ExitCode": exit_code}


def fault_of(kind, container):
    """The code and detail of what is wrong with the service, or None when it is as it should be."""
    if container is None:
        return "missing", {}
    if kind == "step":
        failed = container["State"] == "exited" and container["ExitCode"] != 0
        return ("failed-step", {"exitStatus": container["ExitCode"]}) if failed else None
    if container["State"] != "running":
        return "stopped", {"exitStatus": container["ExitCode"]} if container["State"] == "exited" else {}
    return ("unhealthy", {}) if container["Health"] == "unhealthy" else None


def row_of(name, kind, container, state, maximum, now):
    fault = fault_of(kind, container)
    since_file = state / f"{name}.since"
    if fault is None:
        since_file.unlink(missing_ok=True)
        return {"name": name, "type": kind, "state": "healthy"}

    code, detail = fault
    attempts = read_count(state / f"{name}.tries")

    return {
        "name": name,
        "type": kind,
        "state": "failing",
        "code": code,
        "since": first_seen(since_file, now),
        "attempts": attempts,
        "exhausted": attempts >= maximum,
        "detail": detail,
    }


def first_seen(since_file, now):
    """The time the service was first seen failing, kept from the first failing pass until it is healthy again."""
    if since_file.is_file():
        kept = since_file.read_text(encoding="utf-8").strip()
        try:
            return utc_text(datetime.fromisoformat(kept.replace("Z", "+00:00")))
        except ValueError:
            pass
    since = utc_text(now)
    since_file.write_text(since + "\n", encoding="utf-8")
    return since


def read_count(path):
    try:
        return max(0, int(path.read_text(encoding="utf-8").strip()))
    except (FileNotFoundError, ValueError):
        return 0


def utc_text(moment):
    return moment.astimezone(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def load_json(text):
    try:
        return json.loads(text)
    except json.JSONDecodeError as failure:
        raise ProbeFailed("a probe printed malformed JSON") from failure
