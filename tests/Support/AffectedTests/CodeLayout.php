<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * Where the code the affected-test selection reads stands, under its root: that of the journal, or of an extension.
 */
final readonly class CodeLayout
{
    /**
     * The folders of the journal whose PHP files and scripts are read.
     */
    private const array JOURNAL_FOLDERS = ['app', 'domain', 'database', 'resources/js', 'routes', 'tests'];

    /**
     * The test files every affected run of the journal takes whole, since they judge the build and the code base itself.
     */
    private const array JOURNAL_ALWAYS_RUN = [
        // A wrong list there costs every later check a full read of the code, and no changed class leads to it.
        'tests/Engine/AffectedTests/TypeChecksTest.php',
        // The writer of public copies is also scripts and a Dockerfile, which no changed class leads from.
        'tests/Install/ReleaseWritersTest.php',
    ];

    /**
     * The test folders of the journal an affected run leaves to their own jobs.
     */
    private const array JOURNAL_SEPARATE_RUN_FOLDERS = [
        'tests/Architecture/',
        'tests/Everything/',
        'tests/Extension/',
        'tests/Fixtures/',
        'tests/Recordings/',
        'tests/Screens/',
    ];

    /**
     * @param  list<string>  $folders  the folders whose PHP files and scripts are read
     * @param  list<string>  $alwaysRun  the test files every run takes whole
     * @param  list<string>  $leftOut  the folders that are not read
     */
    public function __construct(
        public array $folders = self::JOURNAL_FOLDERS,
        public array $alwaysRun = self::JOURNAL_ALWAYS_RUN,
        public array $leftOut = self::JOURNAL_SEPARATE_RUN_FOLDERS,
    ) {}

    /**
     * That of an extension, of one domain or several, with the screens it replaces.
     */
    public static function ofExtension(): self
    {
        return new self(
            folders: ['src', 'domain', 'database', 'resources/js', 'routes', 'tests', 'replaces'],
            alwaysRun: [],
            leftOut: ['tests/Fixtures/'],
        );
    }
}
