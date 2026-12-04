#!/bin/sh

is_terminal() {
    [ -t 2 ] && [ "${TERM:-dumb}" != dumb ]
}

read_terminal_columns() {
    local columns
    columns=$(tput cols 2>/dev/null) || columns=
    case "$columns" in
        ''|*[!0-9]*) printf '80\n' ;;
        *) printf '%s\n' "$columns" ;;
    esac
}

read_terminal_lines() {
    local lines
    lines=$(tput lines 2>/dev/null) || lines=
    case "$lines" in
        ''|*[!0-9]*) printf '24\n' ;;
        *) printf '%s\n' "$lines" ;;
    esac
}

# On a terminal the card is a screen of its own: the terminal is cleared and the card sits in its middle both ways.
draw_terminal_card() {
    local card
    card=$(render_terminal_card "$@" && printf '.')
    card=${card%.}
    if is_terminal; then
        clear_terminal_for "$card"
    fi
    printf '%s' "$card" >&2
}

clear_terminal_for() {
    local height top
    height=$(printf '%s' "$1" | wc -l | tr -d ' ')
    top=$((($(read_terminal_lines) - height) / 2))
    [ "$top" -ge 0 ] || top=0
    printf '\033[2J\033[H' >&2
    [ "$top" -eq 0 ] || printf "%${top}s" '' | tr ' ' '\n' >&2
}

render_terminal_card() (
    tone=$1 title=$2 body=$3 address=${4:-}
    columns=$(read_terminal_columns)
    width=62
    [ "$columns" -ge 66 ] || width=$((columns - 4))

    if [ "$width" -lt 34 ]; then
        printf '%s\n%s\n' "$title" "$body"
        [ -z "$address" ] || printf '%s\n' "$address"
        return
    fi

    top_left='+' top_right='+' bottom_left='+' bottom_right='+' edge='|' rule='-'
    accent= reset= bold=
    if is_terminal; then
        top_left='╭' top_right='╮' bottom_left='╰' bottom_right='╯' edge='│' rule='─'
        if [ -z "${NO_COLOR+x}" ]; then
            case "$tone" in
                success) accent=$(printf '\033[32m') ;;
                error) accent=$(printf '\033[33m') ;;
                *) accent=$(printf '\033[36m') ;;
            esac
            reset=$(printf '\033[0m')
            bold=$(printf '\033[1m')
        fi
    fi

    margin=$(((columns - width) / 2))
    inner=$((width - 6))
    border=$(awk -v size="$((width - 2))" -v rule="$rule" 'BEGIN { for (i = 0; i < size; i++) printf "%s", rule }')

    draw_card_row() {
        printf '%*s%s%s%s  %s%-*s%s  %s%s%s\n' \
            "$margin" '' "$accent" "$edge" "$reset" "$2" "$inner" "$1" "$reset" "$accent" "$edge" "$reset"
    }

    {
        printf '%*s%s%s%s%s%s\n' "$margin" '' "$accent" "$top_left" "$border" "$top_right" "$reset"
        draw_card_row '' ''
        draw_card_row "$title" "$bold"
        draw_card_row '' ''
        printf '%s\n' "$body" | fold -s -w "$inner" | while IFS= read -r line; do draw_card_row "$line" ''; done
        if [ -n "$address" ] && [ "${#address}" -le "$inner" ]; then
            draw_card_row '' ''
            draw_card_row "$address" "$accent"
        fi
        draw_card_row '' ''
        printf '%*s%s%s%s%s%s\n' "$margin" '' "$accent" "$bottom_left" "$border" "$bottom_right" "$reset"
        if [ "${#address}" -gt "$inner" ]; then
            printf '\n%*s%s\n' "$margin" '' "$address"
        fi
        printf '\n'
    }
)

spin_terminal() {
    local label columns margin frame
    trap 'exit 0' TERM INT HUP
    label=$1
    columns=$(read_terminal_columns)
    margin=$(((columns - ${#label} - 2) / 2))
    [ "$margin" -ge 0 ] || margin=0

    while :; do
        for frame in ⠋ ⠙ ⠹ ⠸ ⠼ ⠴ ⠦ ⠧ ⠇ ⠏; do
            printf '\r%*s%s %s' "$margin" '' "$frame" "$label" >&2
            sleep 0.10
        done
    done
}

stop_terminal_spinner() {
    kill "$1" 2>/dev/null || :
    wait "$1" 2>/dev/null || :
    printf '\r\033[K' >&2
}

choose_terminal_option() (
    is_terminal || return 1
    title=$1
    shift
    draw_terminal_card info "$title" 'Choose an option, or press Q to quit.'
    index=1
    for label do
        printf '  %d) %s\n' "$index" "$label" >&2
        index=$((index + 1))
    done

    while printf '\n  Choice: ' >&2 && IFS= read -r choice </dev/tty; do
        case "$choice" in q|Q) return 1 ;; esac
        index=1
        for label do
            if [ "$choice" = "$index" ]; then
                printf '%s\n' "$index"
                return 0
            fi
            index=$((index + 1))
        done
    done
    return 1
)
