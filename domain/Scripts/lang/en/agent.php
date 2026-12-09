<?php

declare(strict_types=1);

return [
    'rehearsal_stop' => '{reason}',
    'guidance' => '{text}',
    'owner_request' => <<<'TEXT'
        Work on the script for profile {profile}. Use the script tools available to you.
        Reply to the owner by beginning your final words with ![reply:inbox={inbox},message={number}] and a space.

        {body}
        TEXT,
];
