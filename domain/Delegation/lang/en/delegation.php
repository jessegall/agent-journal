<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Agents start subagents of their own on a profile, each with one job, working in their project folder or a copy of it.',
    'domain.title' => 'Delegation',

    // ----------[ Mcp ]----------

    'mcp.tools.dispatch.description' => 'Starts a subagent of yours on a profile with one job. It gets an inbox with you, whose first message is the work. A subagent that only reads works in your project folder, one that changes files in a copy on a branch of its own. A repeated call with the same work or key gives back the first receipt.',
    'mcp.tools.dispatch.done' => 'Started a subagent',
    'mcp.tools.dispatch.key' => 'A key of up to 120 characters that names this job, so calling again with it gives back the first receipt. Use a new key for new work.',
    'mcp.tools.dispatch.mode' => 'direct to read your folder, worktree for a copy of the project on a branch of its own. Leave it out to choose by the profile: a subagent that changes files gets its own copy.',
    'mcp.tools.dispatch.profile' => 'The id of the profile the subagent works by, from profiles_index.',
    'mcp.tools.dispatch.role' => 'What the subagent is there for, such as Route reviewer; up to 120 characters. It gets a name of its own.',
    'mcp.tools.dispatch.task' => 'The id of the task the subagent is to do. It becomes the subagent\'s, stands in its first message, and you can still change it. Leave it out for work that is no task.',
    'mcp.tools.dispatch.work' => 'The job, up to 20000 characters. It becomes the first message of your inbox with the subagent.',

    // ----------[ Refused ]----------

    'refused.account' => 'There is no account for this profile\'s driver. Connect one under Accounts, then dispatch again.',
    'refused.arguments' => 'agents_dispatch takes only profile, role, work, workspaceMode, requestKey and task. Leave out the others: the subagent works for you, in your folder.',
    'refused.assignment_gone' => 'The subagent of this request was deleted. To start the work again, call agents_dispatch with a new requestKey.',
    'refused.live_run' => 'Only an agent in a running turn can start a subagent. Dispatch from your turn.',
    'refused.tasks' => 'Tasks are turned off in this journal. Leave out task and say in work what is to be done.',
    'refused.writer_needs_tree' => 'A subagent that changes files cannot work in your folder. Leave out workspaceMode, or choose worktree.',
];
