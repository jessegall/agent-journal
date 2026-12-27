# Turns the number typed at a plainly written screen into what was chosen, with what that choice does, as the drawn
# screen gives it; nothing for anything else than the number of a choice.
# Argument: $answer, the line that was typed.

[.sections[]
    | if .type == "confirm" or (.type == "list" and .isChoosable != false) then .items[]
      elif .type == "button" then .
      else empty end] as $choices
| ($answer | ltrimstr(" ") | rtrimstr(" ") | tonumber? // 0) as $number
| if $number >= 1 and $number <= ($choices | length) then $choices[$number - 1]
    | {action: "choose", key, values: {}, choices: {}} + (if .onSelect then {on_select: .onSelect} else {} end)
  else empty end
