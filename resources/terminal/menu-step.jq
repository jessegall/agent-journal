def selectable: .selectable == true and .fixed != true;

def row($panel):
    (.at.y // 0) as $y
    | if (.at.from // "" | startswith("bottom")) then $panel.height + $y
      elif .at.from == "center" then ($panel.height / 2 | floor) + $y
      else $y end;

def reading_order:
    .panel as $panel
    | [.components | to_entries[] | select(.value | selectable)]
    | sort_by(.value | row($panel), .at.x // 0)
    | map(.key);

def nearest($focus; $direction):
    .panel as $panel | (.components[$focus] | row($panel)) as $row
    | [.components | to_entries[] | select(.value | selectable)
        | (((.value | row($panel)) - $row) * $direction) as $distance
        | select($distance > 0) | {index: .key, distance: $distance, x: .value.at.x}]
    | sort_by(.distance, .x)
    | first.index // $focus;

def choose($index):
    if .components[$index].type == "list" and (.components[$index].items | length) > 0 then
        .components[$index] |= (.selected = .items[.cursor].value)
        | if .components[$index].id == "model" then
            .components[$index].selected as $model
            | .components |= map(
                if .choicesBy != null then
                    .items = (.choicesBy[$model] // [])
                    | .selected as $previous
                    | if any(.items[]; .value == $previous) then . else .selected = (.items[0].value // null) end
                    | .selected as $selected
                    | .cursor = (([.items[].value] | index($selected)) // 0)
                else . end
              )
          else . end
    else . end;

def next_focus:
    .focus as $focus | reading_order as $order
    | (($order | index($focus)) // -1) as $position
    | .focus = ($order[(($position + 1) % ($order | length))] // $focus);

def move($focus; $direction):
    .components[$focus] as $component
    | ($component.cursor + $direction) as $candidate
    | if $component.type == "list" and $candidate >= 0 and $candidate < ($component.items | length)
      then .components[$focus].cursor = $candidate
      else .focus = nearest($focus; $direction)
      end;

def edit($focus; $text):
    (.components[$focus].maxLength // 80) as $limit
    | .components[$focus].value |= (. + $text | .[:$limit]);

def start:
    .components |= map(
        if .type == "list" then
            (.items // []) as $items
            | .items = $items
            | .selected = (.selected // $items[0].value)
            | .selected as $selected
            | .cursor = (([$items[].value] | index($selected)) // 0)
        elif .type == "field" then
            .value = (.value // "")
        else . end
    )
    | .focus = (reading_order | first);

def results:
    .components[]
    | if .type == "field" then {id, value}
      elif .type == "list" then {id, value: .selected}
      else empty end
    | "\(.id)=\(.value | tojson)";

if $key == "init" then start
elif $key == "values" then results
elif $key == "back" and any(.components[]; .type == "hints" and any(.actions[]; . == "back")) then
    .result = "back"
elif .focus == null then .
else
    .focus as $focus
    | .components[$focus].type as $type
    | if $key == "up" then move($focus; -1)
      elif $key == "down" then move($focus; 1)
      elif $key == "tab" then next_focus
      elif $key == "enter" and $type == "button" then .result = "submit"
      elif $key == "enter" and $type == "field" then next_focus
      elif ($key == "space" or $key == "enter") and $type == "list" then choose($focus)
      elif $type == "field" and $key == "backspace" then .components[$focus].value |= .[:-1]
      elif $type == "field" and $key == "space" then edit($focus; " ")
      elif $type == "field" and ($key | startswith("text:")) then edit($focus; $key[5:])
      else . end
end
