<?php

declare(strict_types=1);

return [

    // The number of the viewer this release runs, which the installation writes. A viewer of another number shows nothing.
    'viewer_build' => env('JOURNAL_ARTIFACT_VIEWER_BUILD', 'compose-fixture'),

];
