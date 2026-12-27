#!/bin/sh
# Runs the installer's questions about the folder CHOSEN_FOLDER with a user whose choices stand in the file choices in the
# home folder, one line a screen: clear makes the folder free, choose asks for a place until its folder is free and prints it.
# The questions read from a terminal, so the steps run in one of their own, and what they print goes through files.
set -eu

main() {
    local status=0 place
    if [ "${IN_TERMINAL:-no}" = no ]; then
        export IN_TERMINAL=yes
        script -q -e -c "sh '$0' > '$HOME/printed' 2> '$HOME/faults'" /dev/null < /dev/null > /dev/null || status=$?
        cat "$HOME/printed"
        cat "$HOME/faults" >&2
        exit "$status"
    fi
    load_installer
    case "$STEP" in
        clear) clear_chosen_folder "$RELEASE" "$CHOSEN_FOLDER" ;;
        replace)
            INSTALL_WORK=$HOME/work
            clear_chosen_folder "$RELEASE" "$CHOSEN_FOLDER" && replace_confirmed_journal "$CHOSEN_FOLDER"
            ;;
        where)
            choose_machine "$RELEASE" "$CHOSEN_FOLDER" localhost:1 || exit 1
            place=$(choose_install_location "$RELEASE" "$CHOSEN_FOLDER" "$(jq -r '.address' "$(print_location_file)")")
            printf '%s\n' "$place"
            ;;
        reach)
            choose_machine "$RELEASE" "$CHOSEN_FOLDER" localhost:1 || exit 1
            jq -r '.domain' "$(print_location_file)"
            ;;
        stopped)
            INSTALL_WORK=$HOME/work
            remember_made_folder "$CHOSEN_FOLDER" "${MADE_TOP:-$CHOSEN_FOLDER}"
            remove_made_folder
            ;;
        images-before)
            INSTALL_WORK=$HOME/work
            remember_images_before
            remember_images_before
            [ ! -f "$INSTALL_WORK/images-before" ] || cat "$INSTALL_WORK/images-before"
            ;;
        name)
            # The user's id and name are the ones the test names.
            id() { if [ "$1" = -u ]; then printf '%s\n' "${USER_ID:-0}"; else printf '%s\n' "${USER_NAME:-root}"; fi; }
            read_project_name "$CHOSEN_FOLDER"
            ;;
        choose)
            place=$(choose_install_location "$RELEASE" "$CHOSEN_FOLDER" localhost:1)
            read_location_value "$place" folder
            ;;
        details)
            # The progress screen opens with its details, shown twice as a second try does, and one D hides them for good.
            DETAILS_FOLDER=$HOME
            show_details "$HOME/progress"
            show_details "$HOME/progress"
            has_open_details "$HOME/progress" && printf 'open\n'
            # The settings do not exist yet when the details open, as at the start of an install.
            printf 'step one says hello\n' > "$HOME/progress.log"
            sleep 2
            jq -r '.details[].text' "$HOME/progress.more"
            action_toggle_details '' "$HOME/progress" || :
            sleep 2
            has_open_details "$HOME/progress" || printf 'hidden\n'
            stop_details_feeder "$HOME/progress"
            ;;
    esac
}

load_installer() {
    local library
    for library in settings random ports networks lock installation updater-removal; do
        . "$RELEASE/scripts/lib/$library.sh"
    done
    . "$RELEASE/resources/terminal/lib/texts.sh"
    JOURNAL_TEXTS="$RELEASE/resources/terminal/texts.tsv"
    JOURNAL_BUNDLE="$RELEASE/resources/terminal"
    . "$RELEASE/resources/terminal/lib/menu.sh"
    run_one_screen() { fake_screen_run "$@"; }
    for library in install-menu location-screens address-checks install-location install-progress machine-inspection \
        install-existing; do
        . "$RELEASE/installer/lib/$library.sh"
    done
    # The domain points here unless the test says it points elsewhere; the lookup never leaves the machine.
    domain_points_here() { [ "${DOMAIN_POINTS:-here}" = here ]; }
    list_domain_addresses() { [ "${DOMAIN_POINTS:-here}" = here ] || printf '203.0.113.9\n'; }
}

# Mocks the screen: keeps its name and values, and gives the next choice as the screen would.
fake_screen_run() {
    local screen choice count
    screen=$(basename "$1" .json)
    printf '%s\n' "$screen" >> "$HOME/shown"
    count=$(wc -l < "$HOME/shown" | tr -d ' ')
    cp "$2" "$HOME/values-$count"
    choice=$(sed -n "${count}p" "$HOME/choices")
    case "$choice" in
        esc) return 1 ;;
        place) printf '{"action":"choose","key":"continue","values":{"folder":"%s","address":"localhost:1"}}\n' "$CHOSEN_FOLDER" ;;
        bad-name) printf '{"action":"choose","key":"continue","values":{"folder":"%s","address":"localhost:1","name":"a $name"}}\n' "$CHOSEN_FOLDER" ;;
        named) printf '{"action":"choose","key":"continue","values":{"folder":"%s","address":"localhost:1","name":"Lab journal"}}\n' "$CHOSEN_FOLDER" ;;
        place-other-host) printf '{"action":"choose","key":"continue","values":{"folder":"%s","address":"example.com:1"}}\n' "$CHOSEN_FOLDER" ;;
        domain-address) printf '{"action":"choose","key":"continue","values":{"domain":"https://Journal.Example.com:443/start"}}\n' ;;
        offered) printf '{"action":"choose","key":"continue","values":{"folder":"%s","address":"%s"}}\n' "$CHOSEN_FOLDER" "$(jq -r '.address' "$2")" ;;
        server-address) printf '{"action":"choose","key":"continue","values":{"folder":"%s","address":"%s:1"}}\n' "$CHOSEN_FOLDER" "$(list_machine_addresses | head -n 1)" ;;
        server-localhost) printf '{"action":"choose","key":"continue","values":{"folder":"%s","address":"localhost:1"}}\n' "$CHOSEN_FOLDER" ;;
        place-elsewhere) printf '{"action":"choose","key":"continue","values":{"folder":"%s","address":"localhost:1"}}\n' "$HOME/elsewhere" ;;
        change-and-replace) mkdir -p "$CHOSEN_FOLDER/projects/new"; chosen_answer "$1" replace ;;
        *) chosen_answer "$1" "$choice" ;;
    esac
}

# shellcheck disable=SC1091
. "$(dirname "$0")/chosen-answer.sh"

require_free_port() { :; }

absolute_folder() { printf '%s\n' "$1"; }

main "$@"
