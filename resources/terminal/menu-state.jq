# Turns a screen the journal sends into what the drawing holds, and moves it on by one key.
# Arguments: $key, "init" for the first state, or a key the loop read: up, down, tab, enter or text:<letter>.
# Input: the screen's JSON for init, otherwise the state this gave before.

# The keys of the rows the cursor can stand on, top to bottom: list rows, then buttons.
def focusable($screen):
    [$screen.sections[]
        | if .type == "list" then .items[].key
          elif .type == "button" then .key
          else empty end];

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
    {screen: ., focus: first_focus(.), focusable: focusable(.), result: null}
elif $key == "up" then moved(.; -1)
elif $key == "down" or $key == "tab" then moved(.; 1)
elif $key == "enter" then . + {result: {action: "choose", key: .focus}}
elif ($key | startswith("text:")) then
    ($key | .[5:]) as $letter
    | hinted(.; $letter) as $hint
    | if $hint then . + {result: {action: "key", key: $hint.key}} else . end
else . end
