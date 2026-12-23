<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'What the journal does by itself when something happens or at a time you choose.',
    'domain.title' => 'Automations',

    // ----------[ Frontend ]----------

    'frontend.history.empty' => 'No runs yet',
    'frontend.history.failed' => 'History unavailable',
    'frontend.history.label' => 'Runs',
    'frontend.history.more' => 'Show all :count',
    'frontend.history.open' => 'Open',
    'frontend.history.started_at' => 'Ran :time',
    'frontend.history.until' => 'to :time',
    'frontend.limit.daily' => 'Daily',
    'frontend.limit.hint_once' => 'Ends after the first run',
    'frontend.limit.hourly' => 'Hourly',
    'frontend.limit.label' => 'At most',
    'frontend.limit.none' => 'No limit',
    'frontend.limit.once' => 'Once',
    'frontend.repeat.days' => 'On these days',
    'frontend.repeat.hours' => 'Hours between',
    'frontend.repeat.hours_unit' => 'hours',
    'frontend.repeat.label' => 'Repeats',
    'frontend.repeat.missed_times' => 'Missed times',
    'frontend.repeat.missed_times_every_one' => 'Every one missed',
    'frontend.repeat.missed_times_hint' => 'What happens with times that passed while the journal was off.',
    'frontend.repeat.missed_times_only_last' => 'Only the last',
    'frontend.repeat.month_hint' => 'Skips a month without day :day.',
    'frontend.repeat.moved' => 'Clock changes',
    'frontend.repeat.next' => 'Next',
    'frontend.repeat.no_next' => 'No time is left.',
    'frontend.repeat.type.chosen_days' => 'Chosen days',
    'frontend.repeat.type.every_day' => 'Every day',
    'frontend.repeat.type.every_month' => 'Every month',
    'frontend.repeat.type.hours' => 'Every so many hours',
    'frontend.repeat.type.once' => 'Once',
    'frontend.repeat.type.weekdays' => 'Weekdays',
    'frontend.repeat.until' => 'Ends after',
    'frontend.repeat.until_hint' => 'Leave empty to go on.',
    'frontend.check.label' => 'Check fails',
    'frontend.check.command' => 'Command',
    'frontend.check.explained_by_nobody' => 'No explanation',
    'frontend.check.runs' => 'Runs',
    'frontend.check.runs_as' => 'Runs as',
    'frontend.check.runs_in' => 'Runs in',
    'frontend.check.secrets' => 'Uses',
    'frontend.check.every' => 'Every',
    'frontend.check.project' => 'Project',
    'frontend.check.minutes' => 'Minutes',
    'frontend.check.hours' => 'Hours',
    'frontend.check.hand' => 'Only by hand',
    'frontend.check.run' => 'Run check',
    'frontend.check.output' => 'Output',
    'frontend.check.running' => 'Running',
    'frontend.check.passing' => 'Passed',
    'frontend.check.failing' => 'Failed',
    'frontend.check.could_not_run' => 'Could not run',
    'frontend.check.waiting' => 'Waiting for machine',
    'frontend.check.name' => 'Name (optional)',
    'frontend.check.interval' => 'Every :minutes min',

    // ----------[ Mcp ]----------

    'mcp.action_key' => 'Use chat.send_message to send a message.',
    'mcp.all' => 'All',
    'mcp.chat' => 'The inbox ID of another chat of your user. Omit for this chat. Your user approves it first.',
    'mcp.create_place' => 'The inbox to listen in for words or send to at a time. Omit for this chat.',
    'mcp.days' => 'Days of the week, from 1 for Monday to 7 for Sunday.',
    'mcp.destination' => 'The inbox ID to send to. Omit for this chat.',
    'mcp.event_key' => 'Event trigger key supplied by an installed domain.',
    'mcp.event_subject' => 'Optional record reference in the source chat.',
    'mcp.local_time' => 'Local time as YYYY-MM-DDTHH:mm.',
    'mcp.phrase' => 'The whole word or phrase to match.',
    'mcp.place' => 'The current chat reference. Leave empty to use your current chat.',
    'mcp.request_key' => 'A unique key for this request. Reuse it if the answer is lost.',
    'mcp.source' => 'The inbox ID to listen in. Omit for this chat.',
    'mcp.speaker' => 'The actor who must say the words. Omit for anyone in this chat.',
    'mcp.switch_on' => 'Whether the automation should be on.',
    'mcp.target' => 'The automation ID returned by automations_index.',
    'mcp.timezone' => 'Time zone, such as Europe/Amsterdam.',
    'mcp.tools.create.description' => 'Creates an automation in your chat, or in another chat of your user.',
    'mcp.tools.delete.description' => 'Deletes an automation in your chat, or in another chat of your user.',
    'mcp.tools.index.description' => 'Lists automations in your chat, or in another chat of your user.',
    'mcp.tools.read.description' => 'Reads an automation and its latest result. For a check also what its last run printed and its exit code.',
    'mcp.tools.run.description' => 'Runs an automation now, within its limit. Of a check it runs the command once, outside its hourly or daily limit; read the result with automations_read.',
    'mcp.tools.run.check_started' => 'The check runs. Read its output and exit code with automations_read, under lastCheck.',
    'mcp.tools.run.done' => 'Ran an automation',
    'mcp.tools.switch.description' => 'Turns an automation on or off.',
    'mcp.tools.switch.done' => 'Switched an automation',
    'mcp.tools.update.description' => 'Changes an automation in your chat, or in another chat of your user.',
    'mcp.until' => 'Last local date as YYYY-MM-DD.',
    'mcp.version' => 'The version returned by the automation tools.',

    // ----------[ Page ]----------

    'page.action_with_text' => ':action · :text',
    'page.all' => 'All',
    'page.chat' => 'Chat',
    'page.empty' => 'No automations',
    'page.event' => 'Event',
    'page.hours' => '{1} Every hour|[2,*] Every :count hours',
    'page.made_by' => 'Made by :name',
    'page.made_by_you' => 'Made by you',
    'page.maker' => 'Maker',
    'page.open_chat' => 'Open chat',
    'page.record' => 'Automation',
    'page.repeating' => ':frequency · :time',
    'page.said' => 'Words · “:phrase”',
    'page.said_by' => ':name · “:phrase”',
    'page.state' => 'State',
    'page.title' => 'Automations',
    'page.unavailable_action' => 'Action unavailable',
    'page.unknown_maker' => 'Unknown maker',
    'page.unknown_speaker' => 'Someone',

    // ----------[ Refused ]----------

    'refused.action_unavailable' => 'What it does is switched off in the journal. Choose something else.',
    'refused.changed_meanwhile' => ':title changed since you opened it. Open it again to see how it is now.',
    'refused.decision_required' => 'This automation needs approval.',
    'refused.event_subject' => 'Choose a record in this chat.',
    'refused.limit_reached' => 'Its limit lets it run again at :time.',
    'refused.limit_reached.iso_format' => 'D MMM HH:mm:ss',
    'refused.maker_may_not_write' => ':maker made this and may no longer write here. Make a new one.',
    'refused.not_your_users_chat' => 'Choose a chat your user can write in.',
    'refused.nothing_to_say' => 'Choose at least one word.',
    'refused.outside_home' => 'This needs approval outside your current chat. Choose an action in this chat.',
    'refused.still_running' => 'It is still running. Try again in a moment.',
    'refused.time_passed' => 'Choose a time that is still ahead.',
    'refused.time_skipped' => 'The clock in :timezone skips this time. Choose another.',
    'refused.trigger_type' => 'Choose an available trigger.',
    'refused.unavailable_reach' => 'Chat unavailable',
    'refused.unavailable_to_agent' => 'Choose a chat that both you and your user can write in.',
    'refused.used_once' => 'It ran the one time its limit allows. Change the limit to run it again.',
    'refused.without_home' => 'Open a chat before using its automations.',

    // ----------[ Restricted ]----------

    'restricted' => 'Restricted automation',

    // ----------[ Run ]----------

    'run.actor_did_not_start' => 'Agent did not start',
    'run.chain_too_long' => ':count automations and scripts already followed each other.',
    'run.changed' => 'Automation changed',
    'run.failed' => 'Something went wrong. Try it again at another time.',
    'run.missed_time' => 'Missed schedule',
    'run.now' => 'Run now',
    'run.now_uses_once' => 'Use the only run?',
    'run.own_doing' => 'Already ran in this chain.',
    'run.skipped' => ':count time skipped|:count times skipped',
    'run.try_again' => 'Try again',
    'run.word_limit' => 'Run limit',

    // ----------[ Run Cause ]----------

    'run_cause.event' => 'Event',
    'run_cause.run_now' => 'Run now',
    'run_cause.said' => 'Word said',
    'run_cause.time' => 'At its time',

    // ----------[ Run Status ]----------

    'run_status.cancelled' => 'Did not run',
    'run_status.failed' => 'Failed',
    'run_status.skipped' => 'Skipped',
    'run_status.stopped' => 'Did not go off again',
    'run_status.succeeded' => 'Done',
    'run_status.waiting' => 'Running',

    // ----------[ Settings ]----------

    'settings.kept_runs.description' => 'How many runs each automation keeps in its history. Older ones are deleted.',
    'settings.kept_runs.label' => 'Runs an automation keeps',
    'settings.kept_runs.unit' => 'runs',
    'settings.minutes_between.description' => 'How long an automation waits between two times it missed.',
    'settings.minutes_between.label' => 'Between missed times',
    'settings.minutes_between.unit' => 'minutes',
    'settings.most_missed.description' => 'How many missed times an automation still runs for. Older ones are skipped.',
    'settings.most_missed.label' => 'Missed times that still run',
    'settings.most_missed.unit' => 'times',

    // ----------[ Status ]----------

    'status.done' => 'Done',
    'status.needs_you' => 'Needs you',
    'status.off' => 'Paused',
    'status.on' => 'On',

    // ----------[ Time Trigger ]----------

    'time_trigger.list_label.iso_format' => 'll · LT',

    // ----------[ Check ]----------

    'check.label' => 'Check fails',
    'check.default_title' => 'When :command fails',
    'check.run' => 'Run check',
    'check.status.new' => 'Never run',
    'check.status.running' => 'Running',
    'check.status.passing' => 'Passing',
    'check.status.failing' => 'Failing',
    'check.status.could_not_run' => 'Could not run',
    'check.status.waiting' => 'Waiting for machine',
    'check.reason.folder_missing' => 'Folder not found',
    'check.reason.cannot_start' => 'Command could not start',
    'check.reason.not_executable' => 'Command not executable',
    'check.reason.command_missing' => 'Command not found',
    'check.reason.secret_missing' => 'Secret not shared with this agent',
    'check.reason.secret_unsaved' => 'Save it to run it with a secret',
    'check.reason.timed_out' => 'Timed out',
    'check.reason.exit_code' => 'Exit code :code',
    'check.refused.target' => 'Agent or project not found, or not one of yours',
    'check.refused.run_check' => 'Run the check to trigger this automation.',
    'check.mcp.title' => 'Automation name. Omit only for a check named after its command.',
    'check.mcp.explanation' => 'What the command does, for a user who reads no shell: one short line, then a line starting with "- " for each thing it checks. Say whether it changes anything.',
    'check.mcp.target' => 'Where it runs: project:01J… in the folder of a project, or agent:01J… as that agent would, on its image, with the addresses its profile may reach and the secrets it can use. A secret goes in the command as its token.',
];
