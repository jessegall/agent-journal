<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Deprecated\Actors\ActorStore;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Assignments\AssignmentRegistry;
use App\Deprecated\Assignments\Contracts\AssignmentRegistration;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Support\NamesUsedAnywhere;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Keeps each use of a class that only named sites of the project may use, in the files of app, bootstrap and routes,
 * as the file, the line and the name. The test of each class names its sites and judges the uses outside them.
 *
 * @extends ArchitectureValidator<array{file: string, line: int, name: string}>
 */
final readonly class NamesOutsideSitesValidator extends ArchitectureValidator
{
    /**
     * The classes that set who acts, or hold it.
     */
    public const array ACTOR_NAMES = [CurrentActorSetter::class, ActorStore::class];

    /**
     * The classes that register assignable record types and actor types.
     */
    public const array ASSIGNMENT_NAMES = [AssignmentRegistration::class, AssignmentRegistry::class];

    private ProjectRootList $roots;

    // ----------[ Rule ]----------

    public function __construct()
    {
        $this->roots = ProjectRootList::fromComposer(base_path('composer.json'));
    }

    public function key(): string
    {
        return 'names-outside-sites:2-'.sha1(serialize([$this->roots->namespaces, self::watchedNames()]));
    }

    public function paths(): array
    {
        return [base_path('app'), base_path('bootstrap'), base_path('routes')];
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/NamesUsedAnywhere.php')];
    }

    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);
        $uses = new NamesUsedAnywhere($this->roots)->collect($file);
        $watched = array_filter($uses, fn (NameUse $use) => $this->isWatched($use));

        return array_values(array_map(fn (NameUse $use) => $this->factOf($relative, $use), $watched));
    }

    /**
     * The uses of the names in files other than the sites, as "path:line name".
     *
     * @param  list<array{file: string, line: int, name: string}>  $uses  what the walk kept
     * @param  list<string>  $names  the classes only the sites use
     * @param  list<string>  $sites  the files that may use them, as paths from the project
     * @return list<string>
     */
    public static function outside(array $uses, array $names, array $sites): array
    {
        $outside = [];

        foreach ($uses as $use) {
            if (in_array($use['name'], $names, true) && ! in_array($use['file'], $sites, true)) {
                $outside[] = "{$use['file']}:{$use['line']} {$use['name']}";
            }
        }

        return $outside;
    }

    /**
     * @return list<string>
     */
    private static function watchedNames(): array
    {
        return [...self::ACTOR_NAMES, ...self::ASSIGNMENT_NAMES];
    }

    private function isWatched(NameUse $use): bool
    {
        return in_array(ltrim($use->name, '\\'), self::watchedNames(), true);
    }

    /**
     * @return array{file: string, line: int, name: string}
     */
    private function factOf(string $file, NameUse $use): array
    {
        return ['file' => $file, 'line' => $use->line, 'name' => ltrim($use->name, '\\')];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            private const string FIXTURES = 'tests/Deprecated/Fixtures/NamesOutsideSitesValidator/';

            public function test_a_use_of_a_watched_class_is_kept_with_its_file_and_name(): void
            {
                $facts = $this->validator->collect($this->fileOf('UsesActorStore.php'));

                $this->assertNotSame([], $facts);

                foreach ($facts as $fact) {
                    $this->assertSame('app/Planted.php', $fact['file']);
                    $this->assertSame(ActorStore::class, $fact['name']);
                }
            }

            public function test_a_use_of_a_class_nobody_watches_is_left_out(): void
            {
                $this->assertSame([], $this->validator->collect($this->fileOf('UsesCollection.php')));
            }

            public function test_uses_in_files_other_than_the_sites_are_listed_by_file_line_and_name(): void
            {
                $uses = [
                    ['file' => 'app/Site.php', 'line' => 3, 'name' => ActorStore::class],
                    ['file' => 'app/Other.php', 'line' => 8, 'name' => ActorStore::class],
                    ['file' => 'app/Other.php', 'line' => 9, 'name' => 'App\Unwatched'],
                ];

                $outside = NamesOutsideSitesValidator::outside($uses, [ActorStore::class], ['app/Site.php']);

                $this->assertSame(['app/Other.php:8 '.ActorStore::class], $outside);
            }

            private function fileOf(string $fixture): ParsedFile
            {
                $code = (string) file_get_contents(base_path(self::FIXTURES.$fixture));

                return ParsedFile::fromCode(base_path('app/Planted.php'), $code);
            }
        };
    }
}
