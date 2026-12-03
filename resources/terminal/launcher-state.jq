{
    journal: ($journal | sub("^https?://"; "")),
    project: ($folders[0].name // $project),
    path: ($folders[0].path // $path),
    program: $program,
    programLabel: "Claude Code",
    programs: [{label: "Claude Code", value: "claude"}],
    defaultName: $name,
    profiles: [{label: "Default profile", value: null}],
    models: [
        {label: "Haiku", value: "haiku"},
        {label: "Sonnet", value: "sonnet"},
        {label: "Opus", value: "opus"}
    ],
    efforts: (
        [{label: "Low", value: "low"}, {label: "Medium", value: "medium"}, {label: "High", value: "high"}]
        | {haiku: ., sonnet: ., opus: (. + [{label: "Max", value: "max"}])}
    ),
    model: (if $model == "" then "sonnet" else $model end),
    effort: (if $effort == "" then "medium" else $effort end),
    modelFixed: ($model != ""),
    effortFixed: ($effort != "")
}
