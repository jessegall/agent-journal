# Fills the {state.<name>} marks of a screen written ahead of time with the values the caller holds.
# Argument: $state, a JSON object of the values by name; a mark of a name it lacks becomes empty. A line of a list that
# is one mark alone, of a value that is a list, becomes the lines of that list; any other value that is one mark alone,
# of anything but a text, becomes that value, such as how far a bar is or the lines of the details.

def mark_name: capture("^\\{state\\.(?<name>[a-z_]+)\\}$").name;

def list_value: (mark_name? // null) as $name | if $name != null and ($state[$name] | type) == "array" then $state[$name] else null end;

def is_value_mark: (mark_name? // null) as $name | $name != null and ($state | has($name)) and (($state[$name] | type) != "string");

def filled:
    if type == "object" then map_values(filled)
    elif type == "array" then [.[] | if type == "string" and list_value != null then list_value[] | tostring else filled end]
    elif type == "string" and is_value_mark then $state[mark_name]
    elif type == "string" then gsub("\\{state\\.(?<name>[a-z_]+)\\}"; ($state[.name] // "" | tostring))
    else . end;

filled
