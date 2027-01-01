#!/bin/sh
main() {
    SHARED=1
    change_value
}
change_value() {
    SHARED=2
}
main "$@"
