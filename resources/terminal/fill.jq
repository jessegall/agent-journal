def state_value($state; $path):
    ($path | sub("^state\\."; "") | split(".")) as $parts
    | reduce $parts[] as $part ($state;
        if $part | contains("[") then
            ($part | capture("^(?<name>[^\\[]+)\\[(?<key>[^\\]]+)\\]$")) as $choice
            | .[$choice.name][$state[$choice.key]]
        else .[$part] end);

def fill($state):
    walk(
        if type == "string" and test("^\\{state\\.[A-Za-z0-9_.]+\\}$") then
            state_value($state; .[1:-1])
        elif type == "string" then
            gsub("\\{(?<path>state\\.[A-Za-z0-9_.]+)\\}"; state_value($state; .path) // "" | tostring)
        elif type == "object" and (.from? | type) == "string" and (.from | startswith("state.")) then
            state_value($state; .from)
        else .
        end
    );

fill($s[0])
