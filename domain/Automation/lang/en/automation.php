<?php

declare(strict_types=1);

return [
    // ----------[ Page ]----------

    'page.title' => 'Automations',
    'page.record' => 'Automation',
    'page.empty' => 'No automations',
    'page.chat' => 'Chat',
    'page.state' => 'State',
    'page.maker' => 'Maker',
    'page.all' => 'All',
    'page.event' => 'Event',
    'page.said' => 'Words · “:phrase”',
    'page.said_by' => ':name · “:phrase”',
    'page.repeating' => ':frequency · :time',
    'page.hours' => '{1} Every hour|[2,*] Every :count hours',
    'page.unknown_speaker' => 'Someone',
    'page.unknown_maker' => 'Unknown maker',
    'page.unavailable_action' => 'Action unavailable',
    'page.action_with_text' => ':action · :text',
    'page.open_chat' => 'Open chat',
    'page.made_by' => 'Made by :name',
    'page.made_by_you' => 'Made by you',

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
    'frontend.repeat.type.chosen_days' => 'Chosen days',
    'frontend.repeat.type.every_day' => 'Every day',
    'frontend.repeat.type.every_month' => 'Every month',
    'frontend.repeat.type.hours' => 'Every so many hours',
    'frontend.repeat.type.once' => 'Once',
    'frontend.repeat.type.weekdays' => 'Weekdays',
    'frontend.repeat.label' => 'Repeats',
    'frontend.repeat.missed_times' => 'Missed times',
    'frontend.repeat.missed_times_hint' => 'What happens with times that passed while the journal was off.',
    'frontend.repeat.missed_times_every_one' => 'Every one missed',
    'frontend.repeat.missed_times_only_last' => 'Only the last',
    'frontend.repeat.month_hint' => 'Skips a month without day :day.',
    'frontend.repeat.moved' => 'Clock changes',
    'frontend.repeat.next' => 'Next',
    'frontend.repeat.no_next' => 'No time is left.',
    'frontend.repeat.until' => 'Ends after',
    'frontend.repeat.until_hint' => 'Leave empty to go on.',

    // ----------[ Restricted ]----------

    'restricted' => 'Restricted automation',

    // ----------[ Refused ]----------

    'refused.action_unavailable' => 'What it does is switched off in the journal. Choose something else.',
    'refused.changed_meanwhile' => ':title changed since you opened it. Open it again to see how it is now.',
    'refused.decision_required' => 'This automation needs approval.',
    'refused.limit_reached' => 'Its limit lets it run again at :time.',
    'refused.maker_may_not_write' => ':maker made this and may no longer write here. Make a new one.',
    'refused.nothing_to_say' => 'Choose at least one word.',
    'refused.trigger_type' => 'Choose an available trigger.',
    'refused.event_subject' => 'Choose a record in this chat.',
    'refused.still_running' => 'It is still running. Try again in a moment.',
    'refused.time_passed' => 'Choose a time that is still ahead.',
    'refused.time_skipped' => 'The clock in :timezone skips this time. Choose another.',
    'refused.unavailable_reach' => 'Chat unavailable',
    'refused.unavailable_to_agent' => 'Choose a chat that both you and your user can write in.',
    'refused.used_once' => 'It ran the one time its limit allows. Change the limit to run it again.',
    'refused.outside_home' => 'This needs approval outside your current chat. Choose an action in this chat.',
    'refused.without_home' => 'Open a chat before using its automations.',
    'refused.unexpected_tool_fields' => 'Use the tool’s fields. The journal sets the actor and permissions.',

    // ----------[ Mcp ]----------

    'mcp.tools.index.description' => 'Lists automations in your chat.',
    'mcp.tools.read.description' => 'Reads an automation and its latest result.',
    'mcp.tools.create.description' => 'Creates an automation in your chat.',
    'mcp.tools.update.description' => 'Changes an automation in your chat.',
    'mcp.tools.switch.done' => 'Switched an automation',
    'mcp.tools.switch.description' => 'Turns an automation on or off.',
    'mcp.tools.run.done' => 'Ran an automation',
    'mcp.tools.run.description' => 'Runs an automation now, within its limit.',
    'mcp.tools.delete.description' => 'Deletes an automation in your chat.',
    'mcp.place' => 'The current chat reference. Leave empty to use your current chat.',
    'mcp.create_place' => 'The inbox to listen in for words or send to at a time. Omit for this chat.',
    'mcp.target' => 'The automation ID returned by automations_index.',
    'mcp.version' => 'The version returned by the automation tools.',
    'mcp.request_key' => 'A unique key for this request. Reuse it if the answer is lost.',
    'mcp.local_time' => 'Local time as YYYY-MM-DDTHH:mm.',
    'mcp.timezone' => 'Time zone, such as Europe/Amsterdam.',
    'mcp.phrase' => 'The whole word or phrase to match.',
    'mcp.speaker' => 'The actor who must say the words. Omit for anyone in this chat.',
    'mcp.event_key' => 'Event trigger key supplied by an installed domain.',
    'mcp.event_subject' => 'Optional record reference in the source chat.',
    'mcp.source' => 'The inbox ID to listen in. Omit for this chat.',
    'mcp.days' => 'Days of the week, from 1 for Monday to 7 for Sunday.',
    'mcp.until' => 'Last local date as YYYY-MM-DD.',
    'mcp.action_key' => 'Use chat.send_message to send a message.',
    'mcp.destination' => 'The inbox ID to send to. Omit for this chat.',
    'mcp.switch_on' => 'Whether the automation should be on.',
    'mcp.all' => 'All',

    // ----------[ Run ]----------

    'run.actor_did_not_start' => 'Agent did not start',
    'run.chain_too_long' => ':count automations and scripts already followed each other.',
    'run.failed' => 'Something went wrong. Try it again at another time.',
    'run.own_doing' => 'Already ran in this chain.',
    'run.changed' => 'Automation changed',
    'run.missed_time' => 'Missed schedule',
    'run.now' => 'Run now',
    'run.now_uses_once' => 'Use the only run?',
    'run.skipped' => ':count time skipped|:count times skipped',
    'run.try_again' => 'Try again',
    'run.word_limit' => 'Run limit',

    // ----------[ Run Cause ]----------

    'run_cause.run_now' => 'Run now',
    'run_cause.time' => 'At its time',
    'run_cause.said' => 'Word said',
    'run_cause.event' => 'Event',

    // ----------[ Run Status ]----------

    'run_status.cancelled' => 'Did not run',
    'run_status.failed' => 'Failed',
    'run_status.stopped' => 'Did not go off again',
    'run_status.skipped' => 'Skipped',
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
];
