# Turns the number typed at a plainly written screen into what was chosen, as the drawn screen gives it.
# Argument: $answer, the line that was typed.

[.sections[]
    | if .type == "list" and .isChoosable != false then .items[].key
      elif .type == "button" then .key
      else empty end] as $keys
| ($answer | ltrimstr(" ") | rtrimstr(" ") | tonumber? // 0) as $number
| if $number >= 1 and $number <= ($keys | length) then {action: "choose", key: $keys[$number - 1], values: {}, choices: {}}
  else error("Type the number of one of the choices.") end
