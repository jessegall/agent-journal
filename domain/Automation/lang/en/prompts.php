<?php

declare(strict_types=1);

return [
    'asked' => 'The next message of your user asks for an automation. Its draft is open beside this chat, with the id :draft, and still empty. Read the skill or instruction "automations", then fill in that draft with automation_drafts_update, one part at a time, so your user sees it grow. Start no other draft. Times are in :timezone.',
    'handed' => 'Your user started an automation and asks you to help with it. Its draft is open beside this chat, with the id :draft. Read it with automation_drafts_index and the skill or instruction "automations", keep what is in it, and fill in what is left with automation_drafts_update. Start no other draft. Times are in :timezone.',
];
