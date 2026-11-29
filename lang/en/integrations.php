<?php

declare(strict_types=1);

// What each capability a module declares lets the journal do, as the Integrations page says it.
return [
    'abilities' => [
        // A capability's dotted name is its path here: repository.read is repository, then read.
        'repository' => ['read' => 'Clone any repository your account can read, private ones too'],
        'issue' => ['read' => 'Read the issue an agent is asked to work on'],
    ],
];
