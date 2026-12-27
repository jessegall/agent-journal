# Fills the {state.<name>} marks of a screen written ahead of time with the values the caller holds.
# Argument: $state, a JSON object of the values by name; a mark of a name it lacks becomes empty. A line of a list that
# is one mark alone, of a value that is a list, becomes the lines of that list; any other value that is one mark alone,
# of anything but a text, becomes that value, such as how far a bar is or the lines of the details.

# The name of the value a text that is one mark alone stands for; null for any other. Without a try: jq 1.6 loses the
# whole text when one stands inside an update.
def mark_name: if test("^\\{state\\.[A-Za-z0-9_]+\\}$") then .[7:-1] else null end;

def list_value: mark_name as $name | if $name != null and ($state[$name] | type) == "array" then $state[$name] else null end;

def is_value_mark: mark_name as $name | $name != null and ($state | has($name)) and (($state[$name] | type) != "string");

def filled:
    if type == "object" then map_values(filled)
    elif type == "array" then [.[] | if type == "string" and list_value != null then list_value[] | tostring else filled end]
    elif type == "string" and is_value_mark then $state[mark_name]
    elif type == "string" then gsub("\\{state\\.(?<name>[A-Za-z0-9_]+)\\}"; ($state[.name] // "" | tostring))
    else . end;

# A list whose item stands for the rows of a screen value: the item once for each row, its {row.<name>} marks filled.
def row_filled($row):
    if type == "object" then map_values(row_filled($row))
    elif type == "array" then map(row_filled($row))
    elif type == "string" then gsub("\\{row\\.(?<name>[A-Za-z0-9_]+)\\}"; ($row[.name] // "" | tostring))
    else . end;

def repeated:
    if type == "object" and (.repeatFor? // null) != null then
        .repeatFor as $name | .items[0] as $item
        | . + {items: [($state[$name] // [])[] as $row | $item | row_filled($row)]} | del(.repeatFor)
    else . end;

# A list without the items that show only with a value the screen lacks.
def shown:
    if type == "object" and (.items? // null) != null then
        .items |= map(select((.showsWith? // null) as $name | $name == null or ($state[$name] // "") != "") | del(.showsWith?))
    else . end;

(.sections |= map(repeated | shown)) | filled
