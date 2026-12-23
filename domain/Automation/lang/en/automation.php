<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'What the journal does by itself at a time you choose or when someone says a word, such as sending a message.',
    'domain.title' => 'Automations',

    // ----------[ Frontend ]----------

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

    // ----------[ Refused ]----------

    'refused.action_unavailable' => 'What it does is switched off in the journal. Choose something else.',
    'refused.changed_meanwhile' => ':title changed since you opened it. Open it again to see how it is now.',
    'refused.maker_may_not_write' => ':maker made this and may no longer write here. Make a new one.',
    'refused.nothing_to_say' => 'Choose at least one word.',
    'refused.time_passed' => 'Choose a time that is still ahead.',
    'refused.time_skipped' => 'The clock in :timezone skips this time. Choose another.',

    // ----------[ Run ]----------

    'run.chain_too_long' => ':count automations and scripts already followed each other.',
    'run.failed' => 'Something went wrong. Try it again at another time.',
    'run.own_doing' => 'It led to this message itself.',

    // ----------[ Run Status ]----------

    'run_status.cancelled' => 'Did not run',
    'run_status.failed' => 'Failed',
    'run_status.stopped' => 'Did not go off again',
    'run_status.skipped' => 'Skipped',
    'run_status.succeeded' => 'Done',
    'run_status.waiting' => 'Running',

    // ----------[ Settings ]----------

    'settings.minutes_between.description' => 'How long an automation waits between two times it missed.',
    'settings.minutes_between.label' => 'Between missed times',
    'settings.minutes_between.unit' => 'minutes',
    'settings.most_missed.description' => 'How many missed times an automation still runs for. Older ones are skipped.',
    'settings.most_missed.label' => 'Missed times that still run',
    'settings.most_missed.unit' => 'times',

    // ----------[ Status ]----------

    'status.done' => 'Done',
    'status.needs_you' => 'Needs you',
    'status.off' => 'Off',
    'status.on' => 'On',
];
