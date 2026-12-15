# Turns a screen the journal sends into what the drawing holds, and moves it on by one key.
# Arguments: $key, "init" for the first state, or a key the loop read: up, down, tab, enter, backspace, text:<characters>
# or paste:<text>, or "reload" with the screen read again as $ARGS.named.screen.
# Input: the screen's JSON for init, otherwise the state this gave before.

def is_choice($field): $field.type == "choice" or $field.type == "choices";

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

# Enter or space on an option: a single choice takes it, a choice of several takes it or lets it go.
def chose($state; $at):
    ($state.choices[$at.field.name] // []) as $chosen
    | (if $at.field.type == "choice" then [$at.value]
       elif ($chosen | index($at.value)) then $chosen - [$at.value]
       else $chosen + [$at.value] end) as $now
    | $state + {choices: ($state.choices + {($at.field.name): $now})};

# The tabs the cursor stands on, or null.
def tabs_at($state): [$state.screen.sections[] | select(.type == "tabs" and .key == $state.focus)][0];

# Left and right open the tab beside the open one; the loop then asks the journal for that tab's screen.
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

# Whether the screen's key hints offer Enter, as a welcome does; a screen that only waits for work does not.
def offers_enter($screen): [$screen.sections[] | select(.type == "keys") | .keys[] | select(.key == "Enter")] | length > 0;

def is_field($state): $state.values | has($state.focus);

# Typed or pasted text goes into the field the cursor is on, whole, with its control characters taken out.
def typed($state; $text):
    $state + {values: ($state.values + {($state.focus): ($state.values[$state.focus] + ($text | gsub("[\u0000-\u001f\u007f]"; "")))})};

# The cursor starts on the row the screen names as its focus, or else on its first button, on its first row below the
# tabs when it has none, or on the tabs.
def first_focus($screen):
    ([focusable($screen)[] | select(. == $screen.focus)] | first)
        // ([$screen.sections[] | select(.type == "confirm") | .items[0].key] | first)
        // ([$screen.sections[] | select(.type == "button") | .key] | first)
        // ([$screen.sections[] | select(.type == "tabs") | .key] as $tabs | focusable($screen) - $tabs | first)
        // (focusable($screen) | first)
        // "";

def moved($state; $step):
    $state.focusable as $keys
    | (($keys | index($state.focus)) // 0) as $at
    | if ($keys | length) == 0 then $state
      else $state + {focus: $keys[(($at + $step) % ($keys | length) + ($keys | length)) % ($keys | length)]} end;

# A letter chooses the key of the screen's hints that it names, such as S for settings.
def hinted($state; $letter):
    [$state.screen.sections[] | select(.type == "keys") | .keys[] | select((.key | ascii_downcase) == ($letter | ascii_downcase))]
    | first;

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

if $key == "init" then
    {screen: ., focus: first_focus(.), focusable: focusable(.), values: field_values(.), choices: field_choices(.),
        result: null}
elif $key == "reload" then reloaded(.; $ARGS.named.screen)
elif $key == "up" then moved(.; -1)
elif $key == "down" or $key == "tab" then moved(.; 1)
elif ($key == "back" or $key == "right") and tabs_at(.) then switched(.; tabs_at(.); (if $key == "back" then -1 else 1 end))
elif ($key == "enter" or $key == "space") and choice_at(.) then chose(.; choice_at(.))
elif $key == "enter" and is_field(.) and (offers_enter(.screen) | not) then moved(.; 1)
elif $key == "enter" and ((.focus // "") != "" or offers_enter(.screen)) then
    (.focus) as $focus
    | ([.screen.sections[] | (select(.type == "list" or .type == "confirm") | .items[]?), select(.type == "button")
        | select(.key == $focus)
        | .onSelect // empty
        | select(length > 0)] | first // null) as $selected
    | . + {result: ({action: "choose", key: .focus, values: .values, choices: .choices}
        + (if $selected then {on_select: $selected} else {} end))}
elif $key == "space" and is_field(.) then typed(.; " ")
elif $key == "backspace" and is_field(.) then . + {values: (.values + {(.focus): (.values[.focus] | .[:-1])})}
elif ($key | startswith("paste:")) and is_field(.) then typed(.; $key | .[6:])
elif ($key | startswith("text:")) and is_field(.) then typed(.; $key | .[5:])
elif ($key | startswith("text:")) then
    ($key | .[5:]) as $letter
    | hinted(.; $letter) as $hint
    | if $hint then . + {result: ({action: "key", key: $hint.key}
        + (if ($hint.onSelect // {}) | length > 0 then {on_select: $hint.onSelect} else {} end))} else . end
else . end
