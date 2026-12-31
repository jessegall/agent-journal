# The menu a screen ends with: the lines below the last rule its program drew, or else the last twelve, when one of them is
# marked. With a menu and an answer it gives the key that leads there instead: `up`, `down`, `enter` or `escape`, and
# nothing when another menu stands there.
#   jq -Rrs [--arg menu <lines> --arg answer <number or escape>] -f screen-menu.jq

def marked: test("^(❯|›|>)( |$)");
def unmarked: sub("^(❯|›|>) *"; "");

[split("\n")[] | select(. != "")] as $lines
| ($lines | map(test("▔▔▔")) | rindex(true)) as $rule
| (if $rule == null then $lines[-12:] else $lines[$rule + 1:] end) as $shown
| (if ($shown | length) > 1 and any($shown[:-1][]; marked) then $shown else [] end) as $menu
| $ARGS.named as $given
| if $given.answer == null then $menu | join("\n")
  elif ($menu | map(unmarked)) != ($given.menu | split("\n") | map(unmarked)) then empty
  elif $given.answer == "escape" then "escape"
  else ($menu | map(marked) | rindex(true)) as $at
    | (($given.answer | tonumber) - 1) as $wanted
    | if $at < $wanted then "down" elif $at > $wanted then "up" else "enter" end
  end
