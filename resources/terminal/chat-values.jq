# What a new chat starts with: the start screen's choices and the chat's name; an option given on the command line wins.
# Arguments: $model, $effort and $name. Input: the choices.
. + {name: $name}
| if $model == "" then . else .model = $model end
| if $effort == "" then . else .effort = $effort end
