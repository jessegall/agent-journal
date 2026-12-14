# Turns a screen the journal sends into what the drawing holds, and moves it on by one key.
# Arguments: $key, "init" for the first state, or a key the loop read: up, down, tab, enter, backspace, text:<characters>
# or paste:<text>.
# Input: the screen's JSON for init, otherwise the state this gave before.

# The keys of the rows the cursor can stand on, top to bottom: fields by their name, list rows and buttons.
def focusable($screen):
    [$screen.sections[]
        | if .type == "list" then .items[].key
          elif .type == "button" then .key
          elif .type == "field" then .field.name
          else empty end];

# The value of each field as the journal sent it, by the field's name.
def field_values($screen):
    [$screen.sections[] | select(.type == "field") | {key: .field.name, value: (.field.value // "")}] | from_entries;

def is_field($state): $state.values | has($state.focus);

# Typed or pasted text goes into the field the cursor is on, whole, with its control characters taken out.
def typed($state; $text):
    $state + {values: ($state.values + {($state.focus): ($state.values[$state.focus] + ($text | gsub("[\u0000-\u001f\u007f]"; "")))})};

# The cursor starts on the screen's first button, or on its first row when it has none.
def first_focus($screen):
    ([$screen.sections[] | select(.type == "button") | .key] | first) // (focusable($screen) | first) // "";

def moved($state; $step):
    $state.focusable as $keys
    | (($keys | index($state.focus)) // 0) as $at
    | if ($keys | length) == 0 then $state
      else $state + {focus: $keys[(($at + $step) % ($keys | length) + ($keys | length)) % ($keys | length)]} end;

# A letter chooses the key of the screen's hints that it names, such as S for settings.
def hinted($state; $letter):
    [$state.screen.sections[] | select(.type == "keys") | .keys[] | select((.key | ascii_downcase) == ($letter | ascii_downcase))]
    | first;

if $key == "init" then
    {screen: ., focus: first_focus(.), focusable: focusable(.), values: field_values(.), result: null}
elif $key == "up" then moved(.; -1)
elif $key == "down" or $key == "tab" then moved(.; 1)
elif $key == "enter" and is_field(.) then moved(.; 1)
elif $key == "enter" then . + {result: {action: "choose", key: .focus, values: .values}}
elif $key == "backspace" and is_field(.) then . + {values: (.values + {(.focus): (.values[.focus] | .[:-1])})}
elif ($key | startswith("paste:")) and is_field(.) then typed(.; $key | .[6:])
elif ($key | startswith("text:")) and is_field(.) then typed(.; $key | .[5:])
elif ($key | startswith("text:")) then
    ($key | .[5:]) as $letter
    | hinted(.; $letter) as $hint
    | if $hint then . + {result: {action: "key", key: $hint.key}} else . end
else . end
