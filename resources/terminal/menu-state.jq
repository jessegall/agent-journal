# Turns a screen the journal sends into what the drawing holds, and moves it on by one key.
# Arguments: $key, "init" for the first state, "reload" with the screen read again as $ARGS.named.screen, or the key the
# menu library read, by its name: up, down, left, right, tab, enter, escape, backspace, ctrl+<letter>, f<number>,
# text:<characters> or paste:<text>. What a key does comes from the screen's bindings; this only knows how each type of
# action changes the state.
# Input: the screen's JSON for init, otherwise the state this gave before.

def is_choice($field): $field.type == "choice" or $field.type == "choices";

# Whether the screen's key line shows the key, as a welcome shows Enter; a screen that only waits for work does not.
def shown($screen; $key): [$screen.sections[] | select(.type == "keys") | .keys[] | select(.input | index($key))] | length > 0;

# Whether the cursor stands on a text field.
def is_field($state): $state.values | has($state.focus);

# Where the cursor stands in the field it is on, counted from the start: back is how many characters it stands before
# the end.
def at($state): (($state.values[$state.focus] // "") | length) - ($state.back // 0);

# Moves the cursor of the field one character to the left or the right, never past its start or its end.
def cursor_moved($state; $step):
    (($state.values[$state.focus] // "") | length) as $length
    | $state + {back: ([[($state.back // 0) - $step, 0] | max, $length] | min)};

# Whether a binding applies where the cursor stands: moving the cursor in a field applies only on a field.
def applies($state; $binding):
    ($binding.onSelect.type | startswith("move_cursor") | not) or is_field($state);

# What the key does on the screen: its first binding that reads the key, or null for a key the screen does not bind.
def binding($state; $key):
    [$state.screen.bindings[]? | select(.input | index($key)) | select(applies($state; .))] | first;

# The field the cursor stands on after the action of that type: delete_character or clear_field.
def edited($state; $type):
    ($state.values[$state.focus] // "") as $value
    | at($state) as $at
    | if $type == "clear_field" then $state + {values: ($state.values + {($state.focus): ""}), back: 0}
      elif $at == 0 then $state
      else $state + {values: ($state.values + {($state.focus): ($value[:$at - 1] + $value[$at:])})} end;

# The keys of the rows the cursor can stand on, top to bottom: a text field by its name, each option of a choice as
# <name>=<value>, the tabs by their key, list rows and buttons.
def focusable($screen):
    [$screen.sections[]
        | if .type == "list" and .isChoosable != false then .items[].key
          elif .type == "button" then .key
          elif .type == "confirm" then .items[].key
          elif .type == "tabs" then .key
          elif .type == "field" and is_choice(.field) then .field as $field | $field.options[] | "\($field.name)=\(.value)"
          elif .type == "field" then .field.name
          else empty end];

# The options chosen in each choice, by the field's name.
def field_choices($screen):
    [$screen.sections[] | select(.type == "field" and is_choice(.field)) | {key: .field.name, value: (.field.chosen // [])}]
    | from_entries;

# The choice field and option the cursor stands on, or null.
def choice_at($state):
    ($state.focus | split("=")) as $parts
    | if ($parts | length) < 2 then null
      else [$state.screen.sections[] | select(.type == "field" and .field.name == $parts[0]) | .field][0] as $field
        | if $field then {field: $field, value: ($parts[1:] | join("="))} else null end end;

# An option chosen: a single choice takes it, a choice of several takes it or lets it go.
def chose($state; $at):
    ($state.choices[$at.field.name] // []) as $chosen
    | (if $at.field.type == "choice" then [$at.value]
       elif ($chosen | index($at.value)) then $chosen - [$at.value]
       else $chosen + [$at.value] end) as $now
    | $state + {choices: ($state.choices + {($at.field.name): $now})};

# The tabs the cursor stands on, or null.
def tabs_at($state): [$state.screen.sections[] | select(.type == "tabs" and .key == $state.focus)][0];

# Whether the cursor stands on a button or a choice of a question, which sit beside each other on one line.
def on_buttons($state):
    [$state.screen.sections[] | (select(.type == "confirm") | .items[]?), select(.type == "button") | select(.key == $state.focus)]
    | length > 0;

# The tab beside the open one, by the step, is opened; the loop then asks the journal for that tab's screen.
def switched($state; $tabs; $step):
    [$tabs.tabItems[].key] as $keys
    | (($keys | index($tabs.openKey)) // 0) as $at
    | $keys[(($at + $step) % ($keys | length) + ($keys | length)) % ($keys | length)] as $open
    | ([$tabs.tabItems[] | select(.key == $open) | .onSelect // empty | select(length > 0)] | first) as $selected
    | if $open == $tabs.openKey then $state
      else $state + {result: ({action: "tab", key: $open} + (if $selected then {on_select: $selected} else {} end))} end;

# The value of each field as the journal sent it, by the field's name.
def field_values($screen):
    [$screen.sections[] | select(.type == "field") | {key: .field.name, value: (.field.value // "")}] | from_entries;


# Typed or pasted text goes into the field the cursor is on, whole, with its control characters taken out.
def typed($state; $text):
    ($state.values[$state.focus] // "") as $value
    | at($state) as $at
    | ($text | gsub("[\u0000-\u001f\u007f]"; "")) as $clean
    | $state + {values: ($state.values + {($state.focus): ($value[:$at] + $clean + $value[$at:])})};

# The one text field of a screen that asks nothing else, so typing starts at once; Enter sends it.
def only_field($screen):
    [$screen.sections[] | select(.type == "field")] as $fields
    | [$screen.sections[] | select(.type == "list" or .type == "tabs" or .type == "confirm")] as $others
    | if ($fields | length) == 1 and ($others | length) == 0 and (is_choice($fields[0].field) | not) then $fields[0].field.name
      else empty end;

# The cursor starts on the row the screen names as its focus, or else in its only field, on its first button, on its first
# row below the tabs when it has none, or on the tabs.
def first_focus($screen):
    ([focusable($screen)[] | select(. == $screen.focus)] | first)
        // ([$screen.sections[] | select(.type == "confirm") | .items[0].key] | first)
        // ([only_field($screen)] | first)
        // ([$screen.sections[] | select(.type == "button") | .key] | first)
        // ([$screen.sections[] | select(.type == "tabs") | .key] as $tabs | focusable($screen) - $tabs | first)
        // (focusable($screen) | first)
        // "";

def moved($state; $step):
    $state.focusable as $keys
    | (($keys | index($state.focus)) // 0) as $at
    | if ($keys | length) == 0 then $state
      else $state + {focus: $keys[(($at + $step) % ($keys | length) + ($keys | length)) % ($keys | length)]} end;

# A screen read again replaces the one shown: what was typed and chosen stays, and the cursor stays where it stood while
# that row is still there.
def reloaded($state; $screen):
    focusable($screen) as $keys
    | $state + {
        screen: $screen,
        focusable: $keys,
        focus: (if ($keys | index($state.focus)) != null then $state.focus else first_focus($screen) end),
        values: (field_values($screen) + ($state.values | with_entries(select(.key as $name | field_values($screen) | has($name))))),
        choices: (field_choices($screen) + ($state.choices | with_entries(select(.key as $name | field_choices($screen) | has($name)))))
    };

# The choice of the row the cursor stands on: an option is taken or let go; a field moves on to the next one unless the
# key line shows the key, as the screen then takes what was typed; any other row, or a screen whose key line shows the
# key, gives its choice with what the row does.
def chosen($state; $key):
    if choice_at($state) then chose($state; choice_at($state))
    elif is_field($state) and (shown($state.screen; $key) | not) then moved($state; 1)
    elif ($state.focus // "") != "" or shown($state.screen; $key) then
        $state.focus as $focus
        | ([$state.screen.sections[] | (select(.type == "list" or .type == "confirm") | .items[]?), select(.type == "button")
            | select(.key == $focus)
            | .onSelect // empty
            | select(length > 0)] | first // null) as $selected
        | $state + {result: ({action: "choose", key: $state.focus, values: $state.values, choices: $state.choices, seen: $state.screen.values}
            + (if $selected then {on_select: $selected} else {} end))}
    else $state end;

# Whether the action of that type leaves the screen, which the loop then ends with 1.
def leaves($type): $type == "go_back" or $type == "close" or $type == "cancel" or $type == "quit";

# The state after the key's binding: the actions that move the cursor, choose, switch a tab or edit a field change it;
# any other action is the screen's answer, for the loop to carry out.
def acted($state; $binding; $key):
    $binding.onSelect.type as $type
    | if $type == "previous" then moved($state; -1)
      elif $type == "next" then moved($state; 1)
      elif $type == "previous_tab" or $type == "next_tab" then
        (if $type == "previous_tab" then -1 else 1 end) as $step
        | if tabs_at($state) then switched($state; tabs_at($state); $step)
          elif on_buttons($state) then moved($state; $step)
          else $state end
      elif $type == "choose" then chosen($state; $key)
      elif $type == "toggle_option" then (if choice_at($state) then chose($state; choice_at($state)) else $state end)
      elif $type == "delete_character" or $type == "clear_field" then (if is_field($state) then edited($state; $type) else $state end)
      elif $type == "move_cursor_left" then cursor_moved($state; -1)
      elif $type == "move_cursor_right" then cursor_moved($state; 1)
      elif leaves($type) then
        $state + {result: {action: "leave", key: $state.focus, values: $state.values, choices: $state.choices, on_select: $binding.onSelect}}
      else $state + {result: {action: "key", key: $binding.key, on_select: $binding.onSelect}} end;

if $key == "init" then
    {screen: ., focus: first_focus(.), focusable: focusable(.), values: field_values(.), choices: field_choices(.),
        result: null}
elif $key == "reload" then reloaded(.; $ARGS.named.screen)
elif is_field(.) and ($key | startswith("text:")) then typed(.; $key | .[5:])
elif is_field(.) and ($key | startswith("paste:")) then typed(.; $key | .[6:])
else . as $before | binding(.; $key) as $binding
    | if $binding then acted(.; $binding; $key) | (if .focus == $before.focus then . else . + {back: 0} end) else . end end
