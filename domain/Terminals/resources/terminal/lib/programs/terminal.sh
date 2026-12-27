#!/bin/sh
# The scripts that identify a terminal chat or its processes, and the terminal programs a command must leave running.
CHAT_LAUNCHER_PATTERN='launcher\.sh'
CHAT_WAITER_PATTERN='wait-for-work\.sh'
PROCESS_RUNNER_PATTERN='run-process\.sh'

STAYING="$STAYING|(^|[ /])(launcher\.sh|wait-for-work\.sh|run-provider\.sh)(:| |\$)"
STAYING="$STAYING|(^|[ /])(run-subagents\.sh|run-process\.sh)( |\$)"
