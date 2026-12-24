<?php

declare(strict_types=1);

return [
    // ----------[ Change Prepared ]----------

    'change_prepared' => 'Nothing was sent yet. Tell the user what you prepared and give them this link. They answer in the chat. Then read what came of it with integration_changes_read. Prepare a declined change again only when you are asked to.',

    // ----------[ Address Waits ]----------

    'address_waits' => 'Nothing was read yet. The journal reads this address once your user presses Review. Tell the user it waits for them. You read the outcome in the chat, and then find its actions with integration_actions_index.',

    // ----------[ Proposal Waits ]----------

    'proposal_waits' => 'Nothing works yet. Tell the user it waits for them. You read the outcome in the chat.',

    // ----------[ Action Refused ]----------

    'action_refused.argument' => 'Read what the action takes with integration_actions_read.',
    'action_refused.unavailable' => 'Look for it with integration_actions_index.',
];
