# The text typed into the program and not sent yet: the text kept so far (the first file) after the keys of a chunk (the
# second file). Enter, Ctrl-C and Ctrl-U clear it, Backspace takes the last character, escape sequences are left out.
BEGIN { ORS = "" }

FILENAME == ARGV[1] { kept = (FNR == 1 ? $0 : kept "\n" $0); next }

{ chunk = (FNR == 1 ? $0 : chunk "\n" $0) }

END {
    count = split(chunk, keys, "")
    escaping = 0
    for (i = 1; i <= count; i++) {
        key = keys[i]
        if (escaping) {
            if (key ~ /[A-Za-z~]/) escaping = 0
            continue
        }
        if (key == "\033") { escaping = 1; continue }
        if (key == "\177" || key == "\010") { kept = substr(kept, 1, length(kept) - 1); continue }
        if (key == "\r" || key == "\n" || key == "\003" || key == "\025") { kept = ""; continue }
        if (key < " ") continue
        kept = kept key
    }
    print kept
}
