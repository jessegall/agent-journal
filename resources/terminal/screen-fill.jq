# Fills the {state.<name>} marks of a screen written ahead of time with the values the caller holds.
# Argument: $state, a JSON object of the values by name; a mark of a name it lacks becomes empty.

walk(if type == "string" then gsub("\\{state\\.(?<name>[a-z_]+)\\}"; ($state[.name] // "" | tostring)) else . end)
