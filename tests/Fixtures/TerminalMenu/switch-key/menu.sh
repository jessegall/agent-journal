# Stands in for the menu library: keeps the values the switch key screen was given and chooses the key the test names.

screen_act() {
    cp "$2" "$HOME/values"
    action_set_switch_key "{\"values\":{\"key\":\"$CHOICE\"}}"
}

action_value() {
    printf '%s\n' "$1" | jq -r --arg name "$2" '.values[$name]'
}
