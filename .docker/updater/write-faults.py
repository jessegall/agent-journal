"""Publishes the supervisor's final observation as storage/installation/faults.json, version 1: when it was observed
(UTC) and one row for each configured service. The file is replaced whole, so the journal never reads half of one;
a probe that fails leaves the previous file in place.

Arguments: the compose configuration file, the container list file, the supervisor's state folder and its tries.
"""

import json
import os
import sys
from datetime import datetime, timezone
from pathlib import Path

from service_status import read_services, utc_text


def main(configured, containers, state, maximum):
    services = read_services(configured, containers, state, maximum)
    snapshot = {"version": 1, "observedAt": utc_text(datetime.now(timezone.utc)), "services": services}
    target = Path("storage/installation/faults.json")
    temporary = target.with_suffix(".next")
    temporary.write_text(json.dumps(snapshot) + "\n", encoding="utf-8")
    os.replace(temporary, target)


if __name__ == "__main__":
    main(Path(sys.argv[1]), Path(sys.argv[2]), Path(sys.argv[3]), int(sys.argv[4]))
