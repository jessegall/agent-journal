//! A card that names the only commands a shell line may run.

#![allow(clippy::unwrap_used)]

use hooks::card::{Card, Decision, Findings};
use hooks::hook::Event;
use serde_json::json;

#[test]
fn a_card_allows_only_the_commands_it_names() {
    let rule = json!({
        "type": "allowed_commands",
        "condition": {
            "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [],
            "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
        },
        "text": "Only commit.",
        "allowedCommands": ["git add", "git commit"],
    });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();
    let decision = |command: &str| {
        let payload = json!({ "name": "Bash", "type": "shell", "input": { "command": command } });
        let tool = serde_json::from_value(payload).unwrap();

        card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap().decision
    };

    let ordinary = [
        "git add -A",
        "git add a.php && git commit -m \"Repairs\"",
        "git -C . commit -m done",
        "git add . && git commit -m \"a: b\"",
        "git add . 2>&1 >/dev/null",
        "git -C \"$PWD\" --no-pager commit -q -m \"mentions 01j0000000000000000000000a\"",
        "git commit -F - <<'END'\nWhat holds now\nEND",
    ];

    for command in ordinary {
        assert_eq!(decision(command), Decision::Neutral, "{command}");
    }

    let refused = [
        "npm test",
        "git push",
        "git commit -m x && php artisan test",
        "git add $(rm -rf build)",
        "",
        "A=rm; $A -rf src; git add .",
        "git add .; case x in x) rm -rf src;; esac",
        "git() { rm -rf src; }; git add .",
        "git add . > src/app.php",
        "(git add .) > src/app.php",
        "GIT_EDITOR='rm -rf src' git commit",
        "env GIT_EDITOR='rm -rf src' git commit",
        "git -c core.fsmonitor='rm -rf src' add .",
        "git --config-env=core.editor=X commit",
        "git --exec-path=/tmp/x add .",
        "git add . && [[ -n $(rm -rf src) ]]",
        "git add $((1 + $(rm -rf src)))",
        "git add \"${x:-$(rm -rf src)}\"",
        "./git add .",
        "git -C $folder add .",
        "git add . *(e:'rm -rf src':)",
    ];

    for command in refused {
        assert_eq!(decision(command), Decision::Deny, "{command}");
    }
}
