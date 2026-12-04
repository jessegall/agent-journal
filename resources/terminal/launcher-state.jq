def option:
    {label: ((.[0:1] | ascii_upcase) + .[1:]), value: .};

$programs[0] as $available
| ($available | map(select(.command == $program)) | first) as $driver
| {
    journal: ($journal | sub("^https?://"; "")),
    project: ($folders[0].name // $project),
    path: ($folders[0].path // $path),
    program: $program,
    programLabel: $driver.label,
    programs: ($available | map({label, value: .command}) + [{label: "Project tools", value: "tools"}]),
    defaultName: $name,
    profiles: [{label: "Default profile", value: null}],
    models: ($driver.models | map(option)),
    efforts: (
        ($driver.efforts | map(option)) as $options
        | reduce $driver.models[] as $name ({}; .[$name] = $options)
    ),
    model: (if $model == "" then $driver.defaultModel else $model end),
    effort: (if $effort == "" then $driver.defaultEffort else $effort end),
    modelFixed: ($model != ""),
    effortFixed: ($effort != "")
}
