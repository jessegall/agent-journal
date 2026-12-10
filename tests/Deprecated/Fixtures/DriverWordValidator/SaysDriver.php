<?php

declare(strict_types=1);

namespace Tests\Fixtures\DriverWordValidator;

/**
 * The driver starts the session.
 */
final class SaysDriver
{
    public const string TERMINAL = 'TERM_PROGRAM_VERSION';

    public const string FOLDER = 'resources/programs/claude';

    public const string CLASSIFIER = 'ProgramClassifier';
}
