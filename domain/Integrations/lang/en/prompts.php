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

    // ----------[ Github Api ]----------

    'github_api.no_account' => 'GitHub is off in this chat. Your user turns it on under Integrations in the chat.',
    'github_api.limited' => 'This chat uses only the repositories your user chose, and gh works only where all of them are allowed. git works for the chosen ones. For gh your user chooses All under Integrations in the chat.',
    'github_api.held_back' => 'A message from another chat reached this turn, and somebody in that chat may not use this GitHub account. It works again in your next turn, or once your user turns the account on in that chat too.',
    'github_api.sign_in' => 'GitHub no longer takes the login of :name. Your user connects that account again under Integrations.',
    'github_api.refused' => 'The journal does not pass this on to GitHub: :method :path. An agent works on issues, pull requests, releases and workflows there. Ask your user to do this.',
    'github_api.mutation_refused' => 'The journal does not pass this on to GitHub: :names. An agent works on issues and pull requests there. Ask your user to do this.',
    'github_api.unreadable' => 'The journal could not read this GraphQL request whole, so nothing was sent. Write its changes out, without a fragment in them, and give long texts as variables, never between three quotes.',
    'github_api.unknown_caller' => 'The journal does not know this session, so nothing was sent to GitHub.',
];
