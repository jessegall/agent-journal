<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Packages you approve to an exact release, switched on per project.',
    'domain.title' => 'Plugins',

    // ----------[ Refused ]----------

    'refused.checkout_elsewhere' => 'That checkout is not one of this project\'s.',
    'refused.grant_moved' => 'The project\'s access changed meanwhile (now :revision). Look again.',
    'refused.not_approved' => 'Release :version is not approved yet.',
    'refused.duplicate_file' => 'The package names :path twice.',
    'refused.missing_file' => 'The package names :path, but holds no such file.',
    'refused.unknown_permission' => 'The package asks for :permission, which the journal does not know.',
    'refused.run_not_ended' => 'This check is still running; run it again once it ended.',
    'refused.unknown_package' => 'The journal ships no plugin :key.',
    'refused.unsafe_path' => 'The package names :path, which leads outside its folder.',
    'refused.already_approved' => 'Release :version is approved already.',
    'refused.digest_changed' => 'Release :version is not the copy you reviewed. Review it again.',
    'refused.not_owner' => 'Only an owner of the journal approves a plugin or switches it on.',
];
