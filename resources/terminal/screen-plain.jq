# Writes a screen the journal sends as plain lines for a terminal that cannot draw it: its header, its notices and
# each row that can be chosen, numbered from 1.

def clean: tostring | gsub("[\u0000-\u001f\u007f-\u009f]"; " ");

def choices:
    [.sections[]
        | if .type == "list" then .items[] | {key, label: ([.label, .line] | map(select(. != null and . != "")) | join(": "))}
          elif .type == "button" then {key, label}
          else empty end];

(.sections[] | select(.type == "header") | .title, (.line // empty) | clean),
(.sections[] | select(.type == "text") | .lines[] | clean),
(.sections[] | select(.type == "notice") | "[!] " + (.notice.title | clean)),
(choices | to_entries[] | "\(.key + 1). \(.value.label | clean)")
