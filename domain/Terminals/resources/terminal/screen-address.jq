# The address of a screen with the values it opens with, each left out when it is empty.
# Arguments: $values, the choices as an object, or $program, $model, $effort, $skip, $name and $git, and $notice, what the
# screen says.
# Input: the address.
(($ARGS.named.values // {program: $ARGS.named.program, model: $ARGS.named.model, effort: $ARGS.named.effort,
        skip: $ARGS.named.skip, name: $ARGS.named.name, git: $ARGS.named.git})
    + {notice: $notice}) as $given
| [$given | to_entries[] | select(.value != null and .value != "") | "\(.key | @uri)=\(.value | tostring | @uri)"]
    as $query
| if $query == [] then . else "\(.)?\($query | join("&"))" end
