<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RepositoryNameScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * No class or interface keeps records for others as a repository: a read goes to its caller as a relationship, a
 * model method, a resolver property or a read by id, and a write is the command that makes it. A value or a job
 * about a git repository, in a Data or Jobs folder, is not one.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class NoRepositoriesTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/Repositories';

    public function test_a_repository_is_found_and_a_git_repository_value_is_not(): void
    {
        $found = self::repositoriesIn([base_path(self::FIXTURES)]);

        $fixture = self::FIXTURES.'/NoteRepository.php';

        $this->assertSame([self::findingOf($fixture, 'NoteRepository')], $found);
    }

    public function test_no_repository_is_left(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::repositoriesIn($folders));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function repositoriesIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(RepositoryNameScan::class, $folders) as $path => $names) {
            $relative = str_replace(base_path().'/', '', $path);

            if (self::namesGitRepository($relative)) {
                continue;
            }

            foreach ($names as $name) {
                $found[] = self::findingOf($relative, $name);
            }
        }

        sort($found);

        return $found;
    }

    private static function namesGitRepository(string $path): bool
    {
        return str_contains($path, '/Data/') || str_contains($path, '/Jobs/');
    }

    /**
     * How a repository name is listed: its file, then its name.
     */
    private static function findingOf(string $relativePath, string $name): string
    {
        return "{$relativePath}: {$name}";
    }
}
