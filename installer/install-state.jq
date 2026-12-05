# The install menu's starting state: only public values, never the password.
{
    journal: $journal,
    username: $username,
    email: $email,
    systemBridge: "off",
    systemBridgeChoices: [
        {label: "Off: paste a command to link a folder", value: "off"},
        {label: "On: pick folders from the journal", value: "on"}
    ]
}
