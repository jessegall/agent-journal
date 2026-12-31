<?php

declare(strict_types=1);

return [
    // ----------[ Automation Wake ]----------

    'automation_wake' => 'The journal handles the scheduled subagent request on this turn.',

    // ----------[ Refused ]----------

    'refused.assignment_gone' => 'To start the work again, call agents_dispatch with a new requestKey.',

    // ----------[ Stopped Agents ]----------

    'stopped_agents' => '{1} 1 subagent has stopped: :names. Read what it sent, then clean it up with agents_clean_up, or give it work.|[2,*] :count subagents have stopped: :names. Read what each sent, then clean it up with agents_clean_up, or give it work.',

    // ----------[ Stopped Agents More ]----------

    'stopped_agents_more' => ':names and :count more',

    // ----------[ Before Dispatch ]----------

    'before_dispatch' => 'before you start work with another agent',
];
