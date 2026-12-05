{
    remaining=$0
    while (match(remaining, /@(EXECUTABLE|RESERVATION|ID)@/)) {
        name=substr(remaining, RSTART + 1, RLENGTH - 2)
        printf "%s%s", substr(remaining, 1, RSTART - 1), ENVIRON["SUPERVISOR_" name]
        remaining=substr(remaining, RSTART + RLENGTH)
    }
    print remaining
}
