# The instruction files of the project the agent works in. Claude reads none of them itself here: it starts with only
# the settings of the chat folder, so that no setting, hook or server of the project loads.

# Writes the instruction files of the project, each under its name and with the files it imports filled in, to the file
# Claude reads as the instructions of its user, as do the subagents it starts itself; nothing for a project without any:
#   write_project_instructions <project root> <file>
write_project_instructions() {
    local root=$1 file=$2 name text
    rm -f -- "$file"

    for name in CLAUDE.md .claude/CLAUDE.md CLAUDE.local.md; do
        text=$(print_expanded "$root" "$name") || return 1
        [ -n "$text" ] || continue
        printf '%s\n\n%s\n\n' "$(print_text launcher.project_instructions file "$name")" "$text" >> "$file" || return 1
    done
}

# Prints the file with every import outside code replaced by the text of the file it names, four files deep, as Claude
# does. An import that leads out of the project, also by a link, and one that is not there become code, so that Claude
# does not look for them beside the file it gets.
#   print_expanded <project root> <file>
print_expanded() (
    cd "$1" && root=$(pwd -P) || return 1
    ROOT=$root awk -v first="$2" '
        # The path without its . and .. parts; empty for one that leads out of the project.
        function plain(path,    parts, count, kept, i, depth, result) {
            count = split(path, parts, "/"); depth = 0
            for (i = 1; i <= count; i++) {
                if (parts[i] == "" || parts[i] == ".") continue
                if (parts[i] == "..") { if (depth == 0) return ""; depth--; continue }
                kept[++depth] = parts[i]
            }
            result = ""
            for (i = 1; i <= depth; i++) result = result (i > 1 ? "/" : "") kept[i]
            return result
        }
        function folder_of(path) { return path ~ /\// ? substr(path, 1, match(path, /\/[^\/]*$/) - 1) : "" }
        # The file the path stands for, also through links; empty for one that is not there or lies outside the project.
        # Its name holds no character that means something to the shell.
        function real_of(path,    name, command, folder, link) {
            if (path !~ /^[A-Za-z0-9._\/+-]+$/) return ""
            name = path; sub(/^.*\//, "", name)
            command = "cd \"./" folder_of(path) "\" 2>/dev/null && [ -f \"" name "\" ]"
            command = command " && pwd -P && readlink \"" name "\""
            folder = ""; link = ""
            command | getline folder
            command | getline link
            close(command)
            if (index(folder "/", ENVIRON["ROOT"] "/") != 1) return ""
            if (link == "") return path
            return link ~ /^\// ? "" : real_of(plain(folder_of(path) "/" link))
        }
        function expanded(text, from, depth,    result, before, word, target) {
            result = ""
            while (match(text, /(^|[ \t])@[^ \t]+/)) {
                before = substr(text, 1, RSTART - 1)
                word = substr(text, RSTART, RLENGTH)
                text = substr(text, RSTART + RLENGTH)
                if (word ~ /^[ \t]/) { before = before substr(word, 1, 1); word = substr(word, 2) }
                target = substr(word, 2)
                target = target ~ /^\// ? "" : plain((folder_of(from) == "" ? "" : folder_of(from) "/") target)
                printf "%s%s", result, before; result = ""
                target = depth == 0 ? "" : real_of(target)
                if (target == "" || (target in open_files)) { printf "`%s`", word; continue }
                print_file(target, depth - 1)
            }
            return result text
        }
        function print_file(path, depth,    line, is_code, is_mark, parts, count, i, is_first) {
            open_files[path] = 1; is_code = 0; is_first = 1
            while ((getline line < path) > 0) {
                if (! is_first) printf "\n"
                is_first = 0
                is_mark = line ~ /^[ \t]*```/
                if (is_mark) is_code = ! is_code
                if (is_mark || is_code) { printf "%s", line; continue }
                count = split(line, parts, "`")
                for (i = 1; i <= count; i++) {
                    if (i > 1) printf "`"
                    if (i % 2 == 1) printf "%s", expanded(parts[i], path, depth); else printf "%s", parts[i]
                }
            }
            close(path); delete open_files[path]
        }
        BEGIN { first = real_of(first); if (first != "") print_file(first, 4) }
    '
)
