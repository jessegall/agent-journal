#!/bin/sh
# Builds the hooks of a checkout on the test's own other machine.
set -eu

cd "$HOME"
sh "$JOURNAL_TEST_SOURCE/scripts/lib/build-elsewhere.sh" builder "$HOME/releases/$CHECKOUT" hooks
