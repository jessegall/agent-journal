# Checks a screen the journal sent before it is drawn, and gives it back with every control character taken out of its
# texts and no values as an object, never an empty list; a screen it refuses ends jq with an error that names why.
# Arguments: $sections, the section types this command draws, as a JSON list.

def refuse($reason): error("the screen " + $reason);

def clean: walk(if type == "string" then gsub("[\u0000-\u001f\u007f-\u009f]"; "") else . end);

# The keys a user can choose by: the keyed sections and the rows of every list.
def chosen_keys: [.sections[] | (.key // empty), (if .type == "list" or .type == "confirm" then .items[].key else empty end)];

if (.sections | type) != "array" then refuse("has no sections")
elif (.sections | length) > 64 then refuse("has more than 64 sections")
elif any(.sections[]; (.type as $type | $sections | index($type)) == null) then refuse("holds a section this command cannot draw")
elif any(.sections[]; .type == "list" and (.pageSize // 0) > 20) then refuse("shows more than 20 rows a page")
elif (chosen_keys | length) != (chosen_keys | unique | length) then refuse("uses one key twice")
elif .values != null and .values != [] and (.values | type) != "object" then refuse("has values without names")
else clean | if .values == [] then .values = {} else . end end
