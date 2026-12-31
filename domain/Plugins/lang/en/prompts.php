<?php

declare(strict_types=1);

return [
    // ----------[ Check Ended ]----------

    'check_ended' => '{0} The :check check ended :outcome on :checkout, no findings (run :run).|[1,*] The :check check ended :outcome on :checkout, :count findings. Read yours with plugin_checks_read (plugin :plugin, run :run, mine true) and fix them.',

    // ----------[ Copy ]----------

    'copy.unreadable' => 'Your copy could not be read, so the tool did not run. Call it again. If it fails again, run a check of the plugin first.',

    // ----------[ Findings ]----------

    'findings.more' => '{1} One more file: ask for rule :rule.|[2,*] :count more files: ask for rule :rule.',
    'findings.skill' => 'Skill: :skill.',
    'findings.source' => 'Read all of them with plugin_checks_read (plugin :plugin, run :run).',

    // ----------[ Profile ]----------

    'profile.brief' => ':description Read these skills first: :skills.',

    // ----------[ Proposal ]----------

    'proposal.approved' => 'Your user approved :plugin. It is on in the project from your next turn on.',
    'proposal.approved_without_project' => 'Your user approved :plugin. You work in no project, so it is on nowhere yet: your user switches it on for a project.',
    'proposal.failed' => 'The plugin at :plugin could not be loaded: :reason. Check its address and version, and propose it again when that is wrong.',
    'proposal.refused' => 'Your user refused :plugin. Go on without it, and do not propose it again unless your user wants it.',

    // ----------[ Review ]----------

    'review.message' => 'Review this check: plugin :plugin, run :run. Give the result with plugin_reviews_give (plugin :plugin, review :review).',

    // ----------[ Before Plugin ]----------

    'before_plugin' => 'before you use a tool of the :plugin plugin',

    // ----------[ Before Plugin Tool ]----------

    'before_plugin_tool' => 'before you use :tool of the :plugin plugin',
];
