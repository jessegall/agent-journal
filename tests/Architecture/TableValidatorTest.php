<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\DomainRegistry;
use Tests\Architecture\Support\ModelTableReader;
use Tests\Architecture\Support\TableOwner;
use Tests\Architecture\Support\TableScan;
use Tests\Architecture\Support\TableValidator;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Fixtures\Boundary\Tables\Chat\ChatDomain;
use Tests\Fixtures\Boundary\Tables\Plans\PlansDomain;
use Tests\Fixtures\Boundary\Tables\Tasks\Models\Task;
use Tests\Fixtures\Boundary\Tables\Tasks\TasksDomain;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class TableValidatorTest extends TestCase
{
    public function test_queries_pass_on_tables_and_fail_on_every_other_owners_even_a_required_one(): void
    {
        $fixture = ParsedFile::fromPath(base_path('tests/Fixtures/Boundary/RawRows/OwnershipQuery.php'));
        $plansFile = ParsedFile::fromCode($this->folder('Plans/Queries.php'), $fixture->code);

        $this->assertSame([
            [21, ViolationType::OtherOwnersTable, 'messages', 'Core'],
            [22, ViolationType::OtherOwnersTable, 'users', 'Core'],
            [23, ViolationType::OtherOwnersTable, 'links', 'Core'],
            [24, ViolationType::TableNotWritten, '$name', TableValidator::NO_DOMAIN],
            [25, ViolationType::TableNotWritten, 'self::TABLE', TableValidator::NO_DOMAIN],
            [27, ViolationType::OtherOwnersTable, 'messages', 'Core'],
            [20, ViolationType::OtherOwnersTable, 'tasks', 'Tasks'],
        ], $this->keys($this->validator()->violations(TableScan::of($plansFile))));
    }

    public function test_a_migration_neither_keys_nor_changes_another_owners_table(): void
    {
        $this->assertSame(
            [
                [26, ViolationType::ChangesOtherTable, 'tasks', 'Tasks'],
                [15, ViolationType::OtherOwnersTable, 'tasks', 'Tasks'],
                [19, ViolationType::OtherOwnersTable, 'tasks', 'Tasks'],
            ],
            $this->violationKeys('Plans/Database/Migrations/2026_01_03_000000_create_plans_table.php'),
        );
    }

    public function test_an_omitted_pivot_fails_and_a_written_pivot_passes(): void
    {
        $this->assertSame(
            [[20, ViolationType::PivotNotWritten, '$this->belongsToMany(\\'.Task::class.'::class)', TableValidator::NO_DOMAIN]],
            $this->violationKeys('Plans/Models/Plan.php'),
        );
    }

    public function test_a_model_table_must_belong_to_the_model_domain(): void
    {
        $files = [$this->folder('Plans/Models/Plan.php'), $this->folder('Plans/Models/StrayMessage.php')];

        $this->assertSame(
            [[13, ViolationType::ModelTableElsewhere, 'messages', 'Core']],
            $this->keys($this->validator()->violations(ModelTableReader::in($files))),
        );
    }

    public function test_migrations_are_judged_across_domains_and_the_root_folder(): void
    {
        $faults = array_map(
            fn (Violation $violation) => [$violation->type, $violation->subject, $violation->owner],
            $this->validator()->migrationViolations(),
        );

        $this->assertEqualsCanonicalizing([
            [ViolationType::TableCreatedTwice, 'notes', $this->chatTasksMigration()],
            [ViolationType::MigrationNameTwice, '2026_01_01_000000_create_tasks_table.php', $this->chatTasksMigration()],
            [ViolationType::RootMigrationChangesDomainTable, 'tasks', 'Tasks'],
        ], $faults);
    }

    /**
     * @return list<array{int, ViolationType, string, string}>
     */
    private function violationKeys(string $fixture): array
    {
        return $this->keys($this->validator()->violations(TableScan::of(ParsedFile::fromPath($this->folder($fixture)))));
    }

    /**
     * @param  list<Violation>  $violations
     * @return list<array{int, ViolationType, string, string}>
     */
    private function keys(array $violations): array
    {
        return array_map(fn (Violation $violation) => $violation->key(), $violations);
    }

    private function validator(): TableValidator
    {
        $owners = [
            TableOwner::core(dirname(__DIR__, 2).'/app'),
            ...array_map(TableOwner::fromDomain(...), $this->registry()->all()),
        ];

        return TableValidator::for($owners, $this->folder('RootMigrations'));
    }

    private function registry(): DomainRegistry
    {
        return DomainRegistry::from([TasksDomain::class, ChatDomain::class, PlansDomain::class]);
    }

    private function folder(string $path): string
    {
        return dirname($this->registry()->get('Tasks')->folder).'/'.$path;
    }

    private function chatTasksMigration(): string
    {
        return $this->folder('Chat/Database/Migrations/2026_01_01_000000_create_tasks_table.php');
    }
}
