<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Domain\Plans\Support\PhaseTiming;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\CompositionSite;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Architecture\Validators\DomainBoundaryValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every domain uses only its own code, App\Domain, App\Core, outside code and the domains it declares, and the core
 * uses no domain. What its class scan cannot see, such as class names built at run time or raw SQL, is listed in
 * docs/domains/boundary-scan.md.
 */
#[TimeLimit(seconds: 15, reason: 'It reads the facts of the one walk of the project.')]
final class DomainBoundaryTest extends TestCase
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
}
