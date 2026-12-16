<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Choose the command-line programs each profile gives its agents.',
    'domain.title' => 'Toolkits',

    // ----------[ Refused ]----------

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
    'refused.build_pending' => 'The programs of this agent are being installed. The message is sent once they are ready.',
    'refused.build_failed' => 'The programs of the profile :profile could not be installed. Build them again or turn off its toolkits.',
    'refused.shipped' => 'This entry ships with the journal. Copy it to change it.',
    'refused.stale' => 'This entry changed since you opened it. Look again, then save.',

    // ----------[ Title ]----------

    'title' => 'Toolkits',

    // ----------[ Sections ]----------

    'sections.enabled' => 'Enabled',
    'sections.disabled' => 'Disabled',

    // ----------[ Profiles ]----------

    'profiles' => '{1} 1 profile|[2,*] :count profiles',

    // ----------[ Reader ]----------

    'reader.enabled' => 'Enabled in :profiles',
    'reader.version' => 'version :number',
    'reader.version_title' => 'Version :number',
    'reader.version_shipped' => 'Added :date',
    'reader.version_saved' => 'Saved :date',
    'reader.versions' => 'Versions',
    'reader.about_shipped' => 'Comes with the journal and is updated with it.',
    'reader.about_local' => 'Made here. Each change makes a new version, and a profile keeps the one it saved.',
    'reader.type' => 'Type',
    'reader.tools' => 'Tools',
    'reader.tools_direct' => '{0} :total, all from other toolkits|{1} :total, 1 of its own|[2,*] :total, :count of its own',
    'reader.includes' => 'Includes',
    'reader.from' => 'from :name',
    'reader.through' => 'through :name',
    'reader.programs' => 'Programs',
    'reader.check' => 'Check',
    'reader.group' => 'Group',
    'reader.step' => 'Install step',
    'reader.in_kits' => 'In toolkits',
    'reader.installs' => 'Installs',
    'reader.folder' => 'Folder',
    'reader.downloads' => 'Downloads',
    'reader.platforms' => 'Platforms',
    'reader.needs' => 'Needs',
    'reader.needs_nothing' => 'Nothing',
    'reader.step_tools' => 'Tools from this step',

    // ----------[ Running Work ]----------

    'running_work' => 'Builds the image of :profile',

    // ----------[ Landing Line ]----------

    'landing_line' => 'Command-line programs to give the agents of a profile.',

    // ----------[ Empty Notice ]----------

    'empty_notice.title' => 'No entries here',
    'empty_notice.text' => 'Kits, tools and install steps made here show in this list.',

    // ----------[ Filters ]----------

    'filters.toolkits' => 'Toolkits',
    'filters.tools' => 'Tools',
    'filters.steps' => 'Install steps',
    'filters.local' => 'Local',

    // ----------[ Types ]----------

    'types.toolkit' => 'Toolkit',
    'types.tool' => 'Tool',
    'types.step' => 'Install step',

    // ----------[ Summary ]----------

    'summary.includes' => 'Includes :names',
    'summary.empty' => 'No tools yet',
    'summary.recipe' => 'Reviewed recipe',
    'summary.archive' => 'Release archive',
    'summary.base' => 'Already in the agent',
    'summary.tools' => '{0} No tools|{1} 1 tool|[2,*] :count tools',
];
