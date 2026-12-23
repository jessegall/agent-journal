# Writes a screen the journal sends as plain lines for a terminal that cannot draw it: its header, its text, each notice
# with its sign and its second line, each question with what follows from it, how far its work is, each row that only
# reports as a line of its own, and each row that can be chosen numbered from 1.

def clean: tostring | gsub("[\u0000-\u001f\u007f-\u009f]"; " ");

def sign($role): {good: "[x]", warning: "[!]", danger: "[!]"}[$role] // "[i]";

def mark_sign: {done: "[x]", running: "[>]", waiting: "[ ]", failed: "[!]"}[.mark] // "-";

def is_choosable: .type == "button" or .type == "confirm" or (.type == "list" and .isChoosable != false);

def choices:
    [.sections[] | select(is_choosable)
        | if .type != "button" then .items[] | {key, label: ([.label, .line] | map(select(. != null and . != "")) | join(": "))}
          else {key, label} end];

(.sections[]
| if .type == "header" then (.title | clean), (.line // empty | clean)
  elif .type == "text" then .lines[] | clean
  elif .type == "confirm" then (.prompt, .consequence | select(. != null and . != "") | clean)
  elif .type == "notice" then sign(.role) + " " + (.notice.title | clean), (.notice.text // "" | select(. != "") | "    " + clean)
  elif .type == "progress" and .total != null and .total != "" then "\(.label // "" | clean) \(.done) of \(.total)"
  elif .type == "progress" then (.label // "" | clean)
  elif .type == "steps" then [.steps[] | ({Done: "[x]", Running: ">", Stopped: "[!]"}[.state] // "[ ]") + " " + (.label | clean)] | join("    ")
  elif .type == "list" and .isChoosable == false then .items[] | mark_sign + " " + ([.label, .line] | map(select(. != null and . != "") | clean) | join(": "))
  else empty end),
(choices | to_entries[] | "\(.key + 1). \(.value.label | clean)")
