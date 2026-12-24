#!/bin/bash
# Stands in for sleep: a wait of a script, always under a minute, takes a moment. A longer one is a program that a test
# runs, which keeps its name and its time.
case ${1%%.*} in
    [0-9] | [0-5][0-9]) exec /usr/bin/sleep 0.05 ;;
    *) exec -a sleep /usr/bin/sleep "$@" ;;
esac
