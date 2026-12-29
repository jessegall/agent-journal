<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The classes and interfaces a file declares whose name ends in Repository.
 *
 * @extends CodeValidator<string>
 */
final readonly class RepositoryNameScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'repository-names-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $declarations = NodeIndex::findInstanceOf($file->statements, ClassLike::class);
        $names = array_map(self::nameOf(...), $declarations);

        return array_values(array_filter($names, self::isRepositoryName(...)));
    }

    /**
     * @param  ClassLike  $declaration
     * @return string
     */
    private static function nameOf(ClassLike $declaration): string
    {
        return $declaration->name?->toString() ?? '';
    }

    /**
     * @param  string  $name
     * @return bool
     */
    private static function isRepositoryName(string $name): bool
    {
        return str_ends_with($name, 'Repository');
    }

    /**
     * Each repository class with its file; a value or job that names a Git repository is none.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    public static function faultsOf(array $facts): array
    {
        $found = [];

        foreach ($facts as $path => $names) {
            $relative = CodeValidatorRegistry::relativePathOf($path);

            if (str_contains($relative, '/Data/') || str_contains($relative, '/Jobs/')) {
                continue;
            }

            foreach ($names as $name) {
                $found[] = "{$relative}: {$name}";
            }
        }

        sort($found);

        return $found;
    }

    // ----------[ Tests ]----------

    /**
     * No class or interface keeps records for others as a repository: a read goes to its caller as a relationship, a
     * model method, a resolver property or a read by id, and a write is the command that makes it. A value or a job
     * about a git repository, in a Data or Jobs folder, is not one.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('a repository is found and a git repository value is not', ['tests/Fixtures/Repositories'], [
                        'GitRepository',
                        'NoteRepository',
                    ]),
                    new FixtureCase('no repository is left', ['tests/Fixtures/Repositories'], [
                        'GitRepository',
                        'NoteRepository',
                    ]),
                ];
            }

            private const string FIXTURES = 'tests/Fixtures/Repositories';

            public function test_a_repository_is_found_and_a_git_repository_value_is_not(): void
            {
                $found = self::repositoriesIn([base_path(self::FIXTURES)]);

                $fixture = self::FIXTURES.'/NoteRepository.php';

                $this->assertSame(["{$fixture}: NoteRepository"], $found);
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
                return RepositoryNameScan::faultsOf(
                    CodeValidatorRegistry::findingsInFolders(RepositoryNameScan::class, $folders),
                );
            }
        };
    }
}
