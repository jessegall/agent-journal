<?php

declare(strict_types=1);

return [

    // The number of the viewer this release runs, which the installation writes. A viewer of another number shows nothing.
    'viewer_build' => env('JOURNAL_ARTIFACT_VIEWER_BUILD', 'compose-fixture'),

    // The bytes the viewer sends through a tunnel in 30 days, as compose gives them to it; a link gets a quarter.
    'tunnel_period_bytes' => (int) env('JOURNAL_ARTIFACT_PERIOD_BYTES', 750_000_000),

];
