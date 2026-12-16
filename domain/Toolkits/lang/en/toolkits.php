<?php

declare(strict_types=1);

return [

    // ----------[ domain ]----------

    'domain.description' => 'Choose the command-line programs each profile gives its agents.',
    'domain.title' => 'Toolkits',

    // ----------[ refused ]----------

    'refused.build_ready' => 'This build passed every check. There is nothing to retry.',
    'refused.catalog_collision' => 'This release ships :key, which a local entry already uses. Copy that entry under another key and archive it.',
    'refused.catalog_damaged' => 'The catalogue this release ships is damaged at :key. Install the release again.',
    'refused.cycle' => ':path names itself again. Take the last link out.',
    'refused.definition_keys' => 'This definition holds keys its type does not have, or misses some.',
    'refused.missing' => ':path is not in the catalogue. Pick a version that exists.',
    'refused.mixed_versions' => ':key is chosen at versions :first and :second. Choose one version.',
    'refused.platforms' => 'The install steps of this choice share no platform.',
    'refused.not_shipped' => 'Only the journal changes the entries it ships.',
    'refused.preview_changed' => 'The catalogue changed since you reviewed this. Review it again, then save.',
    'refused.profile_unavailable' => 'This profile is not available. Choose another profile.',
    'refused.program_missing' => ':step cannot offer :program as :name. Pick a program it installs, or keep the name of one the agent already has.',
    'refused.program_name' => ':name cannot be a program name. Use small letters, digits, dots, dashes or plus signs.',
    'refused.program_taken' => ':owner already offers the program :name. Choose another name.',
    'refused.program_twice' => 'The program :name comes from both :first and :second. Remove one of them.',
    'refused.step_written' => 'Install steps come with the journal or from a checked release. Add a release instead.',
    'refused.too_large' => ':path goes over the catalogue\'s limits of 32 levels, 1,000 entries or 4,000 links.',
    'refused.wrong_type' => ':path is not the kind of entry its parent may name.',
    'refused.argument' => 'An argument of :pin is longer than 256 bytes or holds a control character.',
    'refused.archived' => 'This entry is archived. Copy it to make a new one.',
    'refused.exports' => 'Give every program of the tool a new name, and only those.',
    'refused.in_use' => '{1} :names still uses this entry. Remove it there first.|[2,*] :count kits and tools still use this entry, such as :names. Remove it there first.',
    'refused.key_taken' => 'The key :key is taken. Choose another key.',
    'refused.no_choice' => 'This profile has no saved choice :number. Pick one from its history.',
    'refused.no_draft' => 'There is no draft to discard. Reload to see the profile as it is.',
    'refused.not_relocatable' => 'This install step ships with the journal and cannot be copied. Copy the tool that uses it instead.',
    'refused.release_file_digest' => 'The release file :member does not match the one its install step was reviewed with. Install the release again.',
    'refused.shipped' => 'This entry ships with the journal. Copy it to change it.',
    'refused.stale' => 'This entry changed since you opened it. Look again, then save.',

];
