# The input a screen written as plain lines takes: choose a numbered row, fill its fields when it has only those, press
# Enter, wait until the work it shows is finished, or press Enter to go back.

[.sections[] | select(.type == "confirm" or (.type == "list" and .isChoosable != false))] as $rows
| [.sections[] | select(.type == "button")] as $buttons
| [.sections[] | select(.type == "field")] as $fields
| [.sections[] | select(.type == "keys") | .keys[]? | select(.key == "Enter")] as $enter
| [.sections[] | select(.type == "progress")] as $work
| if ($rows | length) > 0 then "choose"
  elif ($fields | length) > 0 then "fields"
  elif ($buttons | length) > 0 then "choose"
  elif ($enter | length) > 0 then "enter"
  elif ($work | length) > 0 then "wait"
  else "back" end
