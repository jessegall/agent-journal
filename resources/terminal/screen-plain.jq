# Writes a screen the journal sends as plain lines for a terminal that cannot draw it: its header, its text, each notice
# with its sign and its second line, each question with what follows from it, how far its work is, each row that only
# reports as a line of its own, and each row that can be chosen numbered from 1.
# Arguments, both optional: $part, choices for the numbered rows alone or work for only how far its work is; $now, the
# time in seconds.

def clean: tostring | gsub("[\u0000-\u001f\u007f-\u009f]"; " ");

def sign($role): {good: "[x]", warning: "[!]", danger: "[!]"}[$role // ""] // "[i]";

def mark_sign: {done: "[x]", running: "[>]", waiting: "[ ]", failed: "[!]"}[.mark // ""] // "-";

def is_choosable: .type == "button" or .type == "confirm" or (.type == "list" and .isChoosable != false);

def choices:
    [.sections[] | select(is_choosable)
        | if .type != "button" then .items[] | {key, label: ([.label, .line] | map(select(. != null and . != "")) | join(": "))}
          else {key, label} end];

# How long the work takes, from its first minute on.
def minutes_since($started):
    (((($ARGS.named.now // 0) | tonumber) - $started) / 60 | floor) as $minutes
    | if $minutes < 1 then empty
      elif $minutes < 60 then "\($minutes) min"
      else "\($minutes / 60 | floor) h \($minutes % 60) min" end;

# How far the work is in tens of percents, or which one of how many it is at; nothing while its end is not known.
def amount:
    if (.total | type) != "number" or .total <= 0 then empty
    elif .showsPercent then "\([.done * 10 / .total, 10] | min | floor * 10)%"
    else "\([(.done | floor) + 1, .total] | min)/\(.total)" end;

# The work on one line, which changes with its step, with every ten percent and with every minute.
def work_line:
    [(.label // "" | clean), amount, (.started | numbers | minutes_since(.))] | map(select(. != "")) | join(" · ");

def is_part($name): ($ARGS.named.part // "") == $name;

(.sections[]
| if is_part("choices") or (is_part("work") and .type != "progress") then empty
  elif .type == "header" then (.title | clean), (.line // empty | clean)
  elif .type == "text" then .lines[] | clean
  elif .type == "confirm" then (.prompt, .consequence | select(. != null and . != "") | clean)
  elif .type == "notice" then sign(.role) + " " + (.notice.title | clean), (.notice.text // "" | select(. != "") | "    " + clean)
  elif .type == "progress" then work_line
  elif .type == "steps" then [.steps[] | ({Done: "[x]", Running: ">", Stopped: "[!]"}[.state // ""] // "[ ]") + " " + (.label | clean)] | join("    ")
  elif .type == "list" and .isChoosable == false then .items[] | mark_sign + " " + ([.label, .line] | map(select(. != null and . != "") | clean) | join(": "))
  else empty end),
(if is_part("work") then empty else choices | to_entries[] | "\(.key + 1). \(.value.label | clean)" end)
