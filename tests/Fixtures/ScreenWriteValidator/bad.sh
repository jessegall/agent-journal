#!/bin/sh
# A script that fills a screen's rows itself.

fill_rows() {
    jq --slurpfile rows rows.json '(.sections[] | select(.key == "running") | .items) = $rows[0]' screen.json
}

add_section() {
    jq '.sections += [{type: "text"}]' screen.json
}
