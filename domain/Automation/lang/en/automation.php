<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'What the journal does by itself at a time you choose, such as sending a message.',
    'domain.title' => 'Automations',

    // ----------[ Refused ]----------

    'refused.action_unavailable' => 'What it does is switched off in the journal. Switch it on, or choose something else.',
    'refused.changed_meanwhile' => ':title changed since you opened it. Open it again to see how it is now.',
    'refused.time_passed' => 'Choose a time that is still ahead.',
    'refused.time_skipped' => 'The clock in :timezone skips this time. Choose another.',

    // ----------[ Run ]----------

    'run.failed' => 'Something went wrong. Try it again at another time.',

    // ----------[ Status ]----------

    'status.done' => 'Done',
    'status.needs_you' => 'Needs you',
    'status.off' => 'Off',
    'status.on' => 'On',
];
