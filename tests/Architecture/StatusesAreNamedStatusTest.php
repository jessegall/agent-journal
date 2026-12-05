<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\StatusNamedStateScan;
use Tests\Support\ScanCache\DomainFiles;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ScanCache;

/**
 * A value whose type is a *Status enum is named status, never state, as a property, a parameter or a property of a
 * constructor.
 */
final class StatusesAreNamedStatusTest extends TestCase
{
    private const string STATUS_STATE = '/Status(\|null)? \$state\b/';

    private const string FIXTURE_FOLDER = 'Fixtures/Architecture/Statuses';

    private const string HOW_TO_FIX = 'Name the value status, with every reader (user message 26393, task 3546).';

    public function test_no_status_is_named_state(): void
    {
        $folders = [app_path(), base_path('tests'), ...DomainFiles::domainCode(), ...self::domainTestFolders()];
        $files = array_filter(DomainFiles::in($folders), self::isJudged(...));
        $named = ScanCache::findings(new StatusNamedStateScan(), array_values($files));

        $this->assertNoResults($named, self::HOW_TO_FIX);
    }

    public function test_a_status_named_state_is_caught(): void
    {
        $fixture = ParsedFile::fromPath(base_path('tests/Fixtures/Architecture/Statuses/StatusNamedState.php'));

        $this->assertNotSame([], new StatusNamedStateScan()->resultsIn($fixture));
    }

    /**
     * @return list<string>
     */
    private static function domainTestFolders(): array
    {
        return glob(base_path('domain/*/tests'), GLOB_ONLYDIR) ?: [];
    }

    /**
     * Whether the file is judged: one whose text types a status named state, but the fixture that does so on purpose.
     */
    private static function isJudged(string $path): bool
    {
        $isFixture = str_contains($path, self::FIXTURE_FOLDER);

        return ! $isFixture && preg_match(self::STATUS_STATE, (string) file_get_contents($path)) === 1;
    }
}
