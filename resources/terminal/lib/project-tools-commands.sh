write_project_commands() {
    mkdir -p "$1" && cp "$JOURNAL_BUNDLE"/commands/*.md "$1/"
}

write_project_tool_skills() {
    local target=$1 command name folder
    for command in "$JOURNAL_BUNDLE"/commands/*.md; do
        name=${command##*/}
        name=${name%.md}
        folder="$target/$name"
        mkdir -p "$folder/agents" || return 1
        {
            printf '%s\n' '---' "name: $name"
            sed -e '1d' -e '/^argument-hint:/d' -e '/^Arguments: \$ARGUMENTS$/d' "$command"
        } > "$folder/SKILL.md" || return 1
        printf '%s\n' 'policy:' '  allow_implicit_invocation: false' > "$folder/agents/openai.yaml" || return 1
    done
}
