# Turns the line typed at a plainly written screen into what was chosen, with what that choice does, as the drawn screen
# gives it: the number of a row, or nothing but Enter for the usual one. The number of a text field gives that field, whose
# text is asked for next, and any other line gives nothing.
# Argument: $answer, the line that was typed.

def is_list_row: .type == "confirm" or (.type == "list" and .isChoosable != false);

# The rows the screen numbers, in its order: its choices, and its text fields when it has more to choose than buttons.
def rows:
    any(.sections[]; is_list_row) as $has_rows
    | [.sections[]
        | if is_list_row then .items[]
          elif .type == "button" then .
          elif .type == "field" and $has_rows then {key: .field.name, label: .field.label, line: .field.value, isField: true}
          else empty end];

# The row Enter takes: the first one of a question, or else the first button, the row that is chosen now, the one the
# screen starts on, or its first.
def usual_row:
    .focus as $focus
    | [rows[] | select(.isField | not)] as $rows
    | ([.sections[] | select(.type == "confirm") | .items[0]] | first)
        // ([.sections[] | select(.type == "button")] | first)
        // ([$rows[] | select(.mark == "chosen")] | first)
        // ([$rows[] | select(.key == $focus)] | first)
        // $rows[0];

def field_values: [.sections[] | select(.type == "field") | {key: .field.name, value: (.field.value // "")}] | from_entries;

($answer | gsub("^ +| +$"; "")) as $typed
| ($typed | tonumber? // 0) as $number
| rows as $rows
| (if $typed == "" then usual_row
   elif $number >= 1 and $number <= ($rows | length) then $rows[$number - 1]
   else null end) as $row
| if $row == null then empty
  elif $row.isField then {action: "type", key: $row.key, label: $row.label}
  else {action: "choose", key: $row.key, values: field_values, choices: {}, seen: .values}
      + (if ($row.onSelect // [] | length) > 0 then {on_select: $row.onSelect} else {} end) end
