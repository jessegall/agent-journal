<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'What the journal does by itself at a time you choose, such as sending a message.',
    'domain.title' => 'Automations',

    // ----------[ Refused ]----------

    'refused.action_unavailable' => 'What it does is switched off in the journal. Choose something else.',
    'refused.changed_meanwhile' => ':title changed since you opened it. Open it again to see how it is now.',
    'refused.maker_may_not_write' => ':maker made this and may no longer write here. Make a new one.',
    'refused.time_passed' => 'Choose a time that is still ahead.',
    'refused.time_skipped' => 'The clock in :timezone skips this time. Choose another.',

    // ----------[ Run ]----------

    'run.failed' => 'Something went wrong. Try it again at another time.',

    // ----------[ Run Status ]----------

    'run_status.cancelled' => 'Did not run',
    'run_status.failed' => 'Failed',
    'run_status.succeeded' => 'Done',
    'run_status.waiting' => 'Running',

    // ----------[ Status ]----------

    'status.done' => 'Done',
    'status.needs_you' => 'Needs you',
    'status.off' => 'Off',
    'status.on' => 'On',
];
