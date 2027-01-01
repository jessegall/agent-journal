<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Agents can start subagents, each with a profile and one job.',
    'domain.title' => 'Subagents',

    // ----------[ Automation ]----------

    'automation.start' => 'Start subagent',
    'automation.by' => 'by',
    'automation.with' => 'with',
    'automation.started' => 'Started subagent',
    'automation.parent' => 'Main agent',
    'automation.profile' => 'Profile',
    'automation.role' => 'Role',
    'automation.work' => 'Instructions',
    'automation.needs_chat' => 'Chat required',
    'automation.parent_unavailable' => 'Main agent unavailable in this chat',
    'automation.profile_unavailable' => 'Profile unavailable',
    'automation.example.branches.name' => 'Clean up old branches',
    'automation.example.branches.line' => 'Removes merged branches',
    'automation.example.branches.when' => 'Mondays',
    'automation.example.branches.profile' => 'Developer',
    'automation.example.branches.role' => 'Developer',
    'automation.example.branches.work' => "Remove branches that are merged.\nList what you removed.",

    // ----------[ Bulk ]----------

    'bulk.without_role' => 'without a role',

    // ----------[ Mcp ]----------

    'mcp.tools.dispatch.description' => 'Starts a subagent of yours with one job: the profile gives its brief and what it may use, and any profile runs on any model and effort. It gets an inbox with you, whose first message is the work. A subagent that only reads works in your project folder, one that changes files in a copy on a branch of its own. A repeated call with the same work or key gives back the first receipt.',
    'mcp.tools.dispatch.model' => 'The model the subagent runs, by the ladder of the skill Subagents: :models. Its driver follows from it. Left out, the profile chooses it.',
    'mcp.tools.dispatch.effort' => 'How hard it thinks: low, medium, high, xhigh, max, or ultra for Codex. Leave it out for the profile\'s effort, or the default of the chosen model\'s driver.',
    'mcp.tools.dispatch.done' => 'Started a subagent',
    'mcp.tools.dispatch.image' => 'The id of the image it starts on in place of its profile\'s, from toolkit_images_index. It then runs in a container of the journal, also when yours run on the user\'s machine. Leave it out for the profile\'s image.',
    'mcp.tools.dispatch.key' => 'A key of up to 120 characters that names this job, so calling again with it gives back the first receipt. Use a new key for new work.',
    'mcp.tools.dispatch.mode' => 'direct to read your folder, worktree for a copy of the project on a branch of its own. Leave it out to choose by the profile: a subagent that changes files gets its own copy.',
    'mcp.tools.dispatch.profile' => 'The id of the profile the subagent works by, from profiles_index.',
    'mcp.tools.dispatch.provider' => 'Whose agent it is, such as claude or codex. Leave it out to follow the model, or the profile.',
    'mcp.tools.dispatch.role' => 'What the subagent is there for, such as Route reviewer; up to 120 characters. It gets a name of its own.',
    'mcp.tools.dispatch.task' => 'The id of the task the subagent is to do. It becomes the subagent\'s, stands in its first message, and you can still change it. Leave it out for work that is no task.',
    'mcp.tools.dispatch.machine' => 'The name of a connected machine. Use it when your user names a machine.',
    'mcp.tools.dispatch.commit' => 'The Git commit its copy starts at, also on a machine. Leave it out to use the current commit.',
    'mcp.tools.dispatch.project' => 'The ID of the project it works in, also on a machine. Leave it out to use your current project.',
    'mcp.tools.dispatch.work' => 'The job, up to 20000 characters. It becomes the first message of your inbox with the subagent.',
    'mcp.tools.dispatch_many.description' => 'Starts up to 20 subagents of yours with one call, each with a job of its own, as agents_dispatch does for one. What you give beside jobs counts for every job that does not give its own. A job that is refused stops none of the others: the answer names those that started and those that did not, with the reason.',
    'mcp.tools.dispatch_many.done' => 'Started subagents',
    'mcp.tools.dispatch_many.jobs' => 'The jobs, 1 to 20, each done by a subagent of its own.',
    'mcp.tools.dispatch_many.profile' => 'The id of the profile the subagents work by, from profiles_index. A job may name another.',

    // ----------[ Refused ]----------

    'refused.commit_needs_copy' => 'Use a separate copy for a commit.',
    'refused.assignment_gone' => 'The subagent of this request was deleted.',
    'refused.jobs_count' => 'One call starts 1 to :limit subagents, and this one names :count. Call again with the rest.',
    'refused.live_run' => 'Only an agent in a running turn can start a subagent. Dispatch from your turn.',
    'refused.no_run_history' => 'The main agent has no saved run. Start a turn with it before dispatching work.',
    'refused.tasks' => 'Tasks are turned off in this journal. Leave out task and say in work what is to be done.',
    'refused.terminal_away' => 'The journal cannot reach your terminal now, so no subagent can start in it. Try again in a minute.',
    'refused.machine_image' => 'Select a machine or an image.',
    'refused.machine_needs_copy' => 'Use a separate copy on a connected machine.',
    'refused.writer_needs_tree' => 'A subagent that changes files cannot work in your folder. Leave out workspaceMode, or choose worktree.',

    // ----------[ Settings ]----------

    'settings.stopped_reminder.label' => 'Remind about stopped subagents after',
    'settings.stopped_reminder.description' => 'Set to 0 to turn off',
    'settings.stopped_reminder.unit' => 'tool uses',

    // ----------[ Triggers ]----------

    'triggers.before_dispatch' => 'Before starting a subagent',
    'triggers.every_way' => 'Any tool',
    'triggers.fields.tool' => 'Tool',
];
