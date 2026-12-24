<?php

declare(strict_types=1);

return [
    // ----------[ Check Ended ]----------

    'check_ended' => '{0} The :check check ended :outcome on :checkout, no findings (run :run).|[1,*] The :check check ended :outcome on :checkout, :count findings. Read yours with plugin_checks_read (plugin :plugin, run :run, mine true) and fix them.',

    // ----------[ Findings ]----------

    'findings.more' => '{1} One more file: ask for rule :rule.|[2,*] :count more files: ask for rule :rule.',
    'findings.skill' => 'Skill: :skill.',
    'findings.source' => 'Read all of them with plugin_checks_read (plugin :plugin, run :run).',

    // ----------[ Review ]----------

    'review.message' => 'Review this check: plugin :plugin, run :run. Give the result with plugin_reviews_give (plugin :plugin, review :review).',
];
