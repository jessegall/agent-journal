<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Deprecated\Domains\DomainRegistry;
use Domain\Plans\Support\PhaseTiming;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\BoundaryRootList;
use Tests\Architecture\Support\BoundaryValidator;
use Tests\Architecture\Support\CompositionSite;
use Tests\Architecture\Support\NamesUsedAnywhere;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Every domain uses only its own code, App\Domain, App\Core, outside code and the domains it declares, and core uses
 * no domain. The code roots, Core's and every package's routes and seeders and the Core migrations are judged by the
 * boundary rules; the composition files name only what they compose.
 *
 * @extends ArchitectureValidator<NameUse>
 */
final readonly class DomainBoundaryValidator extends ArchitectureValidator
{
    /**
     * The folders of Core outside its code roots that the boundary check also owns.
     */
    private const array CORE_FOLDERS = ['routes', 'database/seeders', 'database/migrations'];

    /**
     * The folders beside a package's src that the boundary check also owns.
     */
    private const array PACKAGE_FOLDERS = ['routes', 'database/seeders'];

    private ProjectRootList $roots;

    private NamesUsedAnywhere $names;

    // ----------[ Rule ]----------

    public function __construct()
    {
        $this->roots = ProjectRootList::fromComposer(base_path('composer.json'));
        $this->names = new NamesUsedAnywhere($this->roots);
    }

    public function key(): string
    {
        return 'domain-boundary:1-'.$this->names->key();
    }

    public function paths(): array
    {
        $core = array_map(base_path(...), self::CORE_FOLDERS);
        $packages = array_map(self::packageFolders(...), self::PACKAGE_FOLDERS);

        return array_values(array_unique([
            ...parent::paths(),
            ...$core,
            ...array_merge([], ...$packages),
            ...CompositionSite::files(base_path()),
        ]));
    }

    public function collect(ParsedFile $file): array
    {
        return $this->names->collect($file);
    }

    /**
     * The boundary violations of the files' names, and the composition files' own.
     *
     * @param  array<string, list<NameUse>>  $facts
     * @return list<Violation>
     */
    public function validate(array $facts): array
    {
        $entries = DomainRegistry::from(DomainRegistry::installedClasses(base_path()))->all();
        $validator = new BoundaryValidator($entries, $this->roots, new BoundaryRootList($entries, base_path()));
        $composition = CompositionSite::files(base_path());
        $compositionFacts = array_intersect_key($facts, array_flip($composition));
        $otherFacts = array_diff_key($facts, array_flip($composition));

        return [
            ...$validator->violations(array_merge([], ...array_values($otherFacts))),
            ...$validator->compositionViolations(array_merge([], ...array_values($compositionFacts)), base_path()),
        ];
    }

    public function message(): string
    {
        return 'Is the dependency right (add it to the Domain class, with the user\'s yes), or is the code in the '
            .'wrong domain?';
    }

    /**
     * The folder of the name inside every package, beside its src.
     *
     * @return list<string>
     */
    private static function packageFolders(string $name): array
    {
        return ParsedFile::filesMatching(base_path("domain/*/{$name}"));
    }

    // ----------[ Tests ]----------

    /**
     * Every domain uses only its own code, App\Domain, App\Core, outside code and the domains it declares, and the core
     * uses no domain. What its class scan cannot see, such as class names built at run time or raw SQL, is listed in
     * docs/domains/boundary-scan.md.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            #[TimeLimit(seconds: 45, reason: 'A cold cache resolves names in code, strings and docblocks across domains.')]
            public function test_no_domain_crosses_its_boundary(): void
            {
                $violations = array_values(array_filter(
                    ArchitectureTester::findingsOf(DomainBoundaryValidator::class),
                    fn (Violation $violation) => $violation->type !== ViolationType::CompositionMisuse,
                ));

                $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
            }

            public function test_the_root_seeder_can_call_seeders_only(): void
            {
                $seeder = base_path(CompositionSite::Seeders->value);
                $original = (string) file_get_contents($seeder);
                $planted = PhaseTiming::class;

                try {
                    $namespace = 'namespace Database\\Seeders;';
                    file_put_contents($seeder, str_replace($namespace, "{$namespace}\n\nuse {$planted};", $original));
                    $violations = $this->violationsIn([$seeder]);
                } finally {
                    file_put_contents($seeder, $original);
                }

                $this->assertSame([$planted], array_map(fn (Violation $violation) => $violation->subject, $violations));
            }

            public function test_routes_seeders_and_core_migrations_are_scanned_and_owned(): void
            {
                $route = base_path('domain/Tasks/routes/boundary-probe.php');
                $seeder = base_path('database/seeders/BoundaryProbeSeeder.php');
                $private = PhaseTiming::class;
                $routeFolderExisted = is_dir(dirname($route));
                $routeFolderExisted || mkdir(dirname($route), 0777, true);
                file_put_contents($route, "<?php\n\nuse {$private};\n");
                file_put_contents($seeder, "<?php\n\nnamespace Database\\Seeders;\n\nuse {$private};\n");

                try {
                    $violations = $this->violationsIn([$route, $seeder]);
                    $flagged = array_values(
                        array_unique(array_map(fn (Violation $violation) => $violation->file, $violations)),
                    );
                    sort($flagged);
                    $numbers = DomainFileReader::pathsMatching(
                        base_path('database/migrations/0001_01_01_000001_create_number_groups_tables.php'),
                    );
                    $scanned = DomainFileReader::in(new DomainBoundaryValidator()->paths());

                    $this->assertCount(1, $numbers);
                    $this->assertContains($numbers[0], $scanned);
                    $this->assertSame([$seeder, $route], $flagged);
                } finally {
                    unlink($route);
                    unlink($seeder);
                    $routeFolderExisted || rmdir(dirname($route));
                }
            }

            public function test_the_composition_files_name_only_what_they_compose(): void
            {
                $violations = array_values(array_filter(
                    ArchitectureTester::findingsOf(DomainBoundaryValidator::class),
                    fn (Violation $violation) => $violation->type === ViolationType::CompositionMisuse,
                ));

                $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
            }

            /**
             * What the rule finds in the files alone, read as the walk reads them.
             *
             * @param  list<string>  $files
             * @return list<Violation>
             */
            private function violationsIn(array $files): array
            {
                $validator = new DomainBoundaryValidator();

                return $validator->validate(ArchitectureTester::findingsByFile($validator, $files));
            }
        };
    }
}
