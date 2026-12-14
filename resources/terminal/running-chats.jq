# The screen that lists the conversations running in a folder, from their keys, programs and start times.
{
    key: "running-chats",
    title: "Running conversations",
    sections: [
        {type: "header", title: "Running conversations", line: $project},
        {
            type: "list",
            key: "running",
            items: [.[] | {
                key,
                label: .program,
                line: "Started \(.started)",
                href: "",
                icon: "term",
                mark: null,
                markLabel: null,
                contextMenu: null,
                actions: []
            }],
            pageSize: 0,
            isChoosable: true
        },
        {type: "text", lines: ["Choose the conversation whose settings you want to see."]},
        {type: "keys", keys: [{key: "Enter", label: "open"}, {key: "Esc", label: "back"}]}
    ],
    refreshAddress: null,
    values: []
}
