"""Prints each service of the installation that is not as it should be, one tab-separated line each: its name, service
for one that keeps running or step for one that runs once (restart: no), and the code of what is wrong (missing,
stopped, unhealthy or failed-step).

Arguments: a file of docker compose config --format json, a file of docker compose ps --all --format json (one
container per line or one list of them), the supervisor's state folder and its tries. A malformed probe fails.
"""

import sys
from pathlib import Path

from service_status import read_services

for row in read_services(Path(sys.argv[1]), Path(sys.argv[2]), Path(sys.argv[3]), int(sys.argv[4])):
    if row["state"] == "failing":
        print(f"{row['name']}\t{row['type']}\t{row['code']}")
