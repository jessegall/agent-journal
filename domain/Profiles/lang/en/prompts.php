<?php

declare(strict_types=1);

return [
    // ----------[ Addresses Allowed ]----------

    'addresses_allowed' => 'Your user allowed :addresses for the profile :profile. Its agents reach it from their next turn on, and a new subagent on it at once.',

    // ----------[ Addresses Refused ]----------

    'addresses_refused' => 'Your user denied :addresses for the profile :profile. Go on without it, and do not request it again unless your user wants it.',

    // ----------[ Dispatch Off ]----------

    'dispatch_off' => 'Your profile does not let you start subagents. Do the work yourself, or ask the user to turn on Journal subagents in your profile.',

    // ----------[ Files Refused ]----------

    'files_refused' => 'Your profile lets you change files in :folders only, not :file.',

    // ----------[ Journal Tool Refused ]----------

    'journal_tool_refused' => 'Your profile does not allow the journal tool :name. It allows :allowed.',

    // ----------[ Native Dispatch Off ]----------

    'native_dispatch_off' => 'This profile does not let its agents start subagents of their own driver. Start one with agents_dispatch, or turn on “Subagents of Claude Code or Codex” in the profile.',

    // ----------[ Only Commits ]----------

    'only_commits' => 'Your shell only runs git add and git commit. Write each in a plain line of its own.',

    // ----------[ Only Reads ]----------

    'only_reads' => 'You only read here; this may change something. No function or `case`. Temporary files go in "$TMPDIR". Own container: send forms with one curl without -L, to http://localhost:<port>/<path>. Tell who started you what must change.',

    // ----------[ Requirements ]----------

    'requirements' => 'Your profile asks for these before you stop. Run each exactly as it stands here, and fix what fails:',

    // ----------[ Tool Refused ]----------

    'tool_refused' => 'Your profile does not allow :label. It allows :allowed.',

    // ----------[ Refused ]----------

    'refused.moved_by_agent' => 'Start a subagent on it with agents_dispatch, or ask your user.',
];
