<?php

declare(strict_types=1);

return [

    // The number of the viewer this release runs, which the installation writes. A viewer of another number shows nothing.
    'viewer_build' => env('JOURNAL_ARTIFACT_VIEWER_BUILD', 'compose-fixture'),

    // The bytes the viewer sends through a tunnel in 30 days, as compose gives them to it; a link gets a quarter.
    'tunnel_period_bytes' => (int) env('JOURNAL_ARTIFACT_PERIOD_BYTES', 750_000_000),

    // Where a screen is played: the port of the door beside the journal on its own machine, and the second domain of a
    // journal that serves its own domain. Without them there is no Play.
    'play_port' => env('JOURNAL_PLAY_PORT'),
    'play_domain' => env('JOURNAL_PLAY_DOMAIN'),
    'journal_domain' => env('JOURNAL_DOMAIN'),

];
