#!/bin/sh
# A script that hands the screen its values and reads its sections.

write_values() {
    jq -n --arg project "atlas" '{project: $project, running: []}' > values.json
}

count_sections() {
    jq '.sections | length' screen.json
}
