# The input a screen written as plain lines takes: choose a numbered row, fill its fields, press Enter, wait until
# the work it shows is finished, or press Enter to go back.

[.sections[] | select(.type == "button" or .type == "confirm" or (.type == "list" and .isChoosable != false))] as $choosable
| [.sections[] | select(.type == "field")] as $fields
| [.sections[] | select(.type == "keys") | .keys[]? | select(.key == "Enter")] as $enter
| [.sections[] | select(.type == "progress")] as $work
| if ($fields | length) > 0 then "fields"
  elif ($choosable | length) > 0 then "choose"
  elif ($enter | length) > 0 then "enter"
  elif ($work | length) > 0 then "wait"
  else "back" end
