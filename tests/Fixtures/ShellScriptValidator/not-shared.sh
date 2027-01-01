#!/bin/sh
OUTSIDE=1
main() {
    small=1
    change_value
}
change_value() {
    small=2
    OUTSIDE=2
    OTHER=2
}
other_value() {
    OTHER=1
}
main "$@"
