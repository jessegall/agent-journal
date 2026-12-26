# Git runs the programs the settings and hooks of a repository name, also when somebody only looks at it. So a command of
# an agent gets those in a linked folder read-only, and a repository it made loses them. Sourced by the script that runs
# the commands.

# The settings a new repository keeps: how it stores its files, and which remotes and branches it has.
SAFE_CORE='core\.(repositoryformatversion|bare|filemode|logallrefupdates|ignorecase|precomposeunicode|symlinks|autocrlf|eol)'
SAFE_NAMES='extensions\.(objectformat|refstorage)|init\.defaultbranch|user\.(name|email)|submodule\..*\.(url|active)'
SAFE_REMOTES='remote\..*\.(url|pushurl|fetch|push|prune|tagopt)|branch\..*\.(remote|merge|rebase|journalbase)'
SAFE_LINES_LIMIT=1000

NEWLINE='
'

# What Git reads a program from, or reads its settings from another place for.
print_setting_names() {
    printf '%s\n' config config.worktree commondir hooks modules worktrees
}

# Notes what is there before a command, so what it makes itself is known after: note_git_folders <folder> <note>
note_git_folders() {
    local entry
    list_git_folders "$1" > "$2.new" || return 1
    while IFS= read -r entry; do
        case "$entry" in folder\ *) prepare_git_settings "${entry#* * }" ;; esac
    done < "$2.new"
    list_setting_links "$2.new" > "$2.links"
    mv "$2.new" "$2"
}

# Each repository in the folder, as its type, the number the disk gives it and its path. A repository may stand in a
# folder of any name, and a file or a link may take the place of its folder. Git finds .git in any case on a Mac.
list_git_folders() {
    local path
    find "$1" \( -path "$1/.journal" -o -path "$1/.journal.bak*" \) -prune -o \
        -path "*$NEWLINE*" \( -iname .git -o -iname head \) -exec sh -c '
            for path; do
                [ ! -d "$path" ] || path=$path/HEAD
                mv "$path" "$path-not-used"
            done' sh {} + -o \
        -iname .git -prune -print -o -iname head -print 2> /dev/null |
        while IFS= read -r path; do print_git_folder "$path"; done
}

# A path with a line break in it cannot be noted, so what stands there is no repository any more.
print_git_folder() {
    local path=$1 type
    case "$path" in
        */[Hh][Ee][Aa][Dd])
            path=${path%/*}
            [ -e "$path/objects" ] || [ -e "$path/commondir" ] || return 0
            ! is_worktree_of_repository "$path" || return 0
            type=folder
            ;;
        *) if [ -L "$path" ]; then type=link; elif [ -d "$path" ]; then type=folder; else type=file; fi ;;
    esac
    printf '%s %s %s\n' "$type" "$(print_inode "$path")" "$path"
}

# A repository in a folder of any name keeps its worktrees in it. Its commondir leads back to that repository, so it may
# not be replaced, and nothing has to: the repository has its worktrees read-only as a whole, or loses them.
is_worktree_of_repository() {
    case "${1##*/worktrees/}" in "$1" | */*) return 1 ;; esac
    [ -f "${1%/worktrees/*}/HEAD" ] && [ -d "${1%/worktrees/*}/objects" ]
}

# The disk gives a folder that takes the place of another one a number of its own.
print_inode() {
    # shellcheck disable=SC2012
    ls -di "$1" | sed -n '1s/^ *\([0-9]*\).*/\1/p'
}

# Each has to be there before it can be read-only. Git takes a folder whose settings stand elsewhere from commondir; a
# dot says that they stand here.
prepare_git_settings() {
    [ -w "$1" ] || return 0
    mkdir -p "$1/hooks" "$1/modules" "$1/worktrees"
    [ -e "$1/config" ] || [ -L "$1/config" ] || : > "$1/config"
    [ -e "$1/config.worktree" ] || [ -L "$1/config.worktree" ] || : > "$1/config.worktree"
    [ "$(cat "$1/commondir" 2> /dev/null)" = . ] || { put_aside "$1/commondir" && printf '.\n' > "$1/commondir"; }
}

# A link cannot be made read-only, so where it leads to is noted: <link><tab><target>
list_setting_links() {
    local entry path name
    while IFS= read -r entry; do
        case "$entry" in folder\ *) path=${entry#* * } ;; *) continue ;; esac
        for name in $(print_setting_names); do
            [ ! -L "$path/$name" ] || printf '%s\t%s\n' "$path/$name" "$(readlink "$path/$name")"
        done
    done < "$1"
}

# Prints what Docker makes read-only of what was noted, one mount a line: print_git_mounts <folder> <note>
print_git_mounts() {
    local entry path name
    while IFS= read -r entry; do
        path=${entry#* * }
        case "$entry" in
            file\ *) print_mount "$path" "/project${path#"$1"}" ,readonly ;;
            folder\ *)
                [ "$path" = "$1" ] || print_mount "$path" "/project${path#"$1"}" ''
                for name in $(print_setting_names); do
                    [ -L "$path/$name" ] || [ ! -e "$path/$name" ] || print_mount "$path/$name" "/project${path#"$1"}/$name" ,readonly
                done
                ;;
        esac
    done < "$2"
}

# Docker reads a mount as values between commas, and a value between quotes may hold one.
print_mount() {
    printf 'type=bind,"source=%s","target=%s"%s\n' "$(double_quotes "$1")" "$(double_quotes "$2")" "$3"
}

double_quotes() {
    printf '%s' "$1" | sed 's/"/""/g'
}

# Takes away what each repository the command made could have Git run here, and prints its path. Forgets the note, so a
# note that is still there says that a command was cut off: tame_git_folders <folder> <note>
tame_git_folders() {
    local entry
    [ -f "$2" ] || return 0
    list_git_folders "$1" > "$2.after"
    while IFS= read -r entry; do
        is_noted "$entry" "$2" || tame_git_folder "$entry"
    done < "$2.after"
    put_links_back "$2.links"
    rm -f "$2" "$2".*
}

# The same while the command runs, for a repository the index of the project names, as Git looks into those by itself:
# tame_named_repositories <folder> <note>
tame_named_repositories() {
    local path entry tab
    tab=$(printf '\t')
    [ "$1/.git/index" -nt "$2.index" ] && is_noted "$(print_git_folder "$1/.git")" "$2" || return 0
    : > "$2.index"
    GIT_OPTIONAL_LOCKS=0 git -c core.fsmonitor=false --git-dir="$1/.git" ls-files -z --stage 2> /dev/null |
        tr '\0' '\n' | sed -n "s/^160000 [^$tab]*$tab//p" |
        while IFS= read -r path; do
            [ -e "$1/$path/.git" ] || [ -L "$1/$path/.git" ] || continue
            entry=$(print_git_folder "$1/$path/.git")
            is_noted "$entry" "$2" || tame_git_folder "$entry"
        done
}

is_noted() {
    grep -Fqx -e "$1" "$2"
}

tame_git_folder() {
    local type=${1%% *} path=${1#* * } name
    printf '%s\n' "$path"
    if [ "$type" != folder ]; then
        put_aside "$path"
        return 0
    fi
    for name in config.worktree commondir modules worktrees; do put_aside "$path/$name"; done
    [ ! -L "$path/hooks" ] && [ -z "$(find "$path/hooks" ! -type d ! -name '*.sample' 2> /dev/null)" ] ||
        put_aside "$path/hooks"
    keep_safe_settings "$path"
}

keep_safe_settings() {
    local name value tab
    tab=$(printf '\t')
    rm -rf "$1/config.safe" && : > "$1/config.safe" || return 0
    if [ -f "$1/config" ] && [ ! -L "$1/config" ]; then
        # Each name and its value come on one line, with a tab between them.
        (cd / && git config --no-includes --file "$1/config" --null --list 2> /dev/null) | tr '\n\0' '\t\n' |
            grep -E "^($SAFE_CORE|$SAFE_NAMES|$SAFE_REMOTES)$tab" | head -n "$SAFE_LINES_LIMIT" |
            while IFS=$tab read -r name value; do
                (cd / && git config --file "$1/config.safe" --add "$name" "$value")
            done
    fi
    put_aside "$1/config"
    mv "$1/config.safe" "$1/config"
}

put_links_back() {
    local link target tab
    tab=$(printf '\t')
    while IFS=$tab read -r link target; do
        [ "$(readlink "$link" 2> /dev/null)" != "$target" ] || continue
        put_aside "$link"
        ln -s "$target" "$link"
    done < "$1"
}

# It goes to a name Git never reads, where the user can still look at it.
put_aside() {
    [ -e "$1" ] || [ -L "$1" ] || return 0
    rm -rf "$1-not-used"
    mv "$1" "$1-not-used"
}
