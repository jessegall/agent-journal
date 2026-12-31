# Runs a command that reads {input} in an image a plugin brings. lib/pieces.sh stands before this text, so the image needs
# only sh. INPUT_0, INPUT_1 and so on hold the input as plain JSON; WORK_FOLDER is where it goes.
set -eu

main() {
    print_pieces INPUT > "${WORK_FOLDER:-/tmp}/input.json"
    exec "$@"
}

main "$@"
