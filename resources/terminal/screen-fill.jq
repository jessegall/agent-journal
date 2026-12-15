# Fills the {state.<name>} marks of a screen written ahead of time with the values the caller holds.
# Argument: $state, a JSON object of the values by name; a mark of a name it lacks becomes empty. A line that is one
# mark alone, of a value that is a list, becomes the lines of that list; a value that is one mark alone, of a number or
# of nothing, becomes that number or null, such as how far a bar is.

def mark_name: capture("^\\{state\\.(?<name>[a-z_]+)\\}$").name;

def list_value: (mark_name? // null) as $name | if $name != null and ($state[$name] | type) == "array" then $state[$name] else null end;

def is_amount_mark: (mark_name? // null) as $name | $name != null and ($state | has($name))
    and (($state[$name] | type) == "number" or ($state[$name] | type) == "null");

walk(
    if type == "array" then map(if type == "string" and list_value != null then list_value[] | tostring else . end)
    elif type == "string" and is_amount_mark then $state[mark_name]
    elif type == "string" and list_value == null then gsub("\\{state\\.(?<name>[a-z_]+)\\}"; ($state[.name] // "" | tostring))
    else . end
)
