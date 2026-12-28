# Starts Docker on a Mac so it has the priority of a program the user opened, whoever asks for it.

# The name launchd knows the start by.
DOCKER_START_LABEL=nl.agent-journal.docker-start

# A program keeps the limit of what started it for as long as it runs: one that a service or an agent starts would wait for
# every other program, and each page of the journal with it. So launchd starts OrbStack, with a job without a limit.
#   start_orbstack <path of orbctl>
start_orbstack() {
    local domain folder status=0
    domain=gui/$(id -u)
    folder=$(mktemp -d "${TMPDIR:-/tmp}/docker-start.XXXXXX") || return 1
    print_start_job "$1" > "$folder/start.plist"
    launchctl bootout "$domain/$DOCKER_START_LABEL" > /dev/null 2>&1 || :
    # Opening the app from the desktop preserves its priority if the job could not be loaded.
    launchctl bootstrap "$domain" "$folder/start.plist" > /dev/null 2>&1 || open -a OrbStack || status=$?
    rm -rf -- "$folder"
    return "$status"
}

print_start_job() {
    cat << EOF_JOB
<?xml version="1.0" encoding="UTF-8"?>
<plist version="1.0"><dict>
  <key>Label</key><string>$DOCKER_START_LABEL</string>
  <key>ProgramArguments</key><array><string>$1</string><string>start</string></array>
  <key>RunAtLoad</key><true/>
  <key>ProcessType</key><string>Interactive</string>
  <key>AbandonProcessGroup</key><true/>
</dict></plist>
EOF_JOB
}
