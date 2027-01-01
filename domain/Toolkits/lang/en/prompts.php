<?php

declare(strict_types=1);

return [
    // ----------[ Refused ]----------

    'refused.image_not_built' => 'You build it with toolkit_images_build.',

    // ----------[ Build ]----------

    'build.ready' => 'Image :name is ready: :id.',
    'build.failed' => 'Image :name could not be built for :provider: :reason. Look at it with toolkit_images_index.',

    // ----------[ Proposal ]----------

    'proposal.approved' => 'Your user approved the tool :tool for image :image. Build it with toolkit_images_build.',
    'proposal.declined' => 'Your user denied the tool :tool for image :image. Go on without it.',
    'proposal.declined_because' => 'Your user denied the tool :tool for image :image: :why',
];
