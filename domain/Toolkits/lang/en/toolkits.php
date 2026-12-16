<?php

declare(strict_types=1);

return [

    // ----------[ domain ]----------

    'domain.description' => 'Choose the command-line programs each profile gives its agents.',
    'domain.title' => 'Toolkits',

    // ----------[ refused ]----------

    'refused.cycle' => ':path names itself again. Take the last link out.',
    'refused.definition_keys' => 'This definition holds keys its type does not have, or misses some.',
    'refused.missing' => ':path is not in the catalogue. Pick a version that exists.',
    'refused.mixed_versions' => ':key is chosen at versions :first and :second. Choose one version.',
    'refused.platforms' => 'The install steps of this choice share no platform.',
    'refused.program_name' => ':name cannot be a program name. Use small letters, digits, dots, dashes or plus signs.',
    'refused.program_twice' => 'The program :name comes from both :first and :second. Remove one of them.',
    'refused.too_large' => ':path goes over the catalogue\'s limits of 32 levels, 1,000 entries or 4,000 links.',
    'refused.wrong_type' => ':path is not the kind of entry its parent may name.',
    'refused.argument' => 'An argument of :pin is longer than 256 bytes or holds a control character.',
    'refused.archived' => 'This entry is archived. Copy it to make a new one.',
    'refused.in_use' => '{1} One profile or kit still uses this entry. Remove it there first.|[2,*] :count profiles or kits still use this entry. Remove it there first.',
    'refused.shipped' => 'This entry ships with the journal. Copy it to change it.',
    'refused.stale' => 'This entry changed since you opened it. Look again, then save.',

];
