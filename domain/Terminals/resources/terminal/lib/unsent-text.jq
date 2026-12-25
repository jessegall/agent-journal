# The text typed into the driver and not sent yet: the text kept so far ($kept) after the keys of a chunk ($chunk).
# Enter, Ctrl-C and Ctrl-U clear it, Backspace takes the last character, escape sequences, such as ESC O Q of the key F2,
# and the terminal's replies, such as ESC P > | tmux 3.6b ESC \, which run until ESC \ or BEL, are left out.
def escape: 27;

reduce ($chunk | explode[]) as $key ({kept: ($kept | explode), escaping: 0, reply: false, previous: null};
    if .reply then
        if $key == 7 or ($key == 92 and .previous == escape) then .reply = false else . end
    elif .escaping == 1 and ($key == 80 or $key == 93 or $key == 95) then
        .escaping = 0 | .reply = true
    elif .escaping == 1 and $key == 79 then
        .escaping = 2
    elif .escaping > 0 then
        if ($key >= 65 and $key <= 90) or ($key >= 97 and $key <= 122) or $key == 126 then .escaping = 0 else .escaping = 2 end
    elif $key == escape then
        .escaping = 1
    elif $key == 127 or $key == 8 then
        .kept |= .[:-1]
    elif $key == 13 or $key == 10 or $key == 3 or $key == 21 then
        .kept = []
    elif $key < 32 then
        .
    else
        .kept += [$key]
    end
    | .previous = $key)
| .kept
| implode
