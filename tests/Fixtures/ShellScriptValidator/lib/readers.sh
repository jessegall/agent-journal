#!/bin/sh
# Reading what jq prints.

read_first_names() {
    jq -r '.names[]' "$1" | head -n 1
    jq -r '.names[]' "$1" 2>&1 | head -n 1
    jq -r '.names[]' "$1" |
        sort | grep -q Ada
    jq -r '.names[]' "$1" | while IFS= read -r name; do printf '%s\n' "$name"; done
    jq -r '.names[]' "$1" | { read -r name; printf '%s\n' "$name"; }
}

read_safe_names() {
    jq -r 'first(.names[])' "$1"
    jq -r '.names[]' "$1" | sort
    jq -e '.names' "$1" > /dev/null || head -n 1 "$1"
    head -n 1 "$1" | jq -r '.name'
}
