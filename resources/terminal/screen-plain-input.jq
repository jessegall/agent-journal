# The input a screen written as plain lines takes: choose a numbered row, fill its fields, press Enter, or wait
# until the work it shows is finished.

[.sections[] | select(.type == "button" or .type == "confirm" or (.type == "list" and .isChoosable != false))] as $choosable
| [.sections[] | select(.type == "field")] as $fields
| [.sections[] | select(.type == "keys") | .keys[]? | select(.key == "Enter")] as $enter
| if ($fields | length) > 0 then "fields"
  elif ($choosable | length) > 0 then "choose"
  elif ($enter | length) > 0 then "enter"
  else "wait" end
