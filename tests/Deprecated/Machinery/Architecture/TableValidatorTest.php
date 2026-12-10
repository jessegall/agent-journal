<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\TableType;
use Tests\Architecture\Support\TableUse;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Architecture\TestCase;
use Tests\Architecture\Validators\Domains\TableUseValidator;
use Tests\Fixtures\Boundary\Tables\Tasks\Models\Task;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class TableValidatorTest extends TestCase
{
    private const string TABLES = 'tests/Deprecated/Fixtures/Boundary/Tables';

    public function test_queries_pass_on_tables_and_fail_on_every_other_owners_even_a_required_one(): void
    {
        $fixture = ParsedFile::fromPath(base_path('tests/Deprecated/Fixtures/Boundary/RawRows/OwnershipQuery.php'));
        $plansFile = ParsedFile::fromCode($this->folder('Plans/Queries.php'), $fixture->code);
        $uses = TableUseValidator::usesIn([$plansFile->path => new TableUseValidator()->collect($plansFile)]);

        $actual = $this->keys($this->validator()->violationsOf($this->facts(), $uses));
        $this->assertSame([
            [21, ViolationType::OtherOwnersTable, 'messages', 'Core'],
            [22, ViolationType::OtherOwnersTable, 'users', 'Core'],
            [23, ViolationType::OtherOwnersTable, 'links', 'Core'],
            [24, ViolationType::TableNotWritten, '$name', TableUseValidator::NO_DOMAIN],
            [25, ViolationType::TableNotWritten, 'self::TABLE', TableUseValidator::NO_DOMAIN],
            [27, ViolationType::OtherOwnersTable, 'messages', 'Core'],
            [20, ViolationType::OtherOwnersTable, 'tasks', 'Tasks'],
        ], $actual);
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
        $subject = '$this->belongsToMany(\\'.Task::class.'::class)';

        $this->assertSame(
            [[20, ViolationType::PivotNotWritten, $subject, TableUseValidator::NO_DOMAIN]],
            $this->violationKeys('Plans/Models/Plan.php'),
        );
    }

    public function test_a_model_table_must_belong_to_the_model_domain(): void
    {
        $files = [$this->folder('Plans/Models/Plan.php'), $this->folder('Plans/Models/StrayMessage.php')];
        $facts = array_intersect_key($this->facts(), array_flip($files));
        $uses = array_filter(
            TableUseValidator::usesIn($facts),
            fn (TableUse $use) => $use->type === TableType::ModelTable,
        );

        $actual = $this->keys($this->validator()->violationsOf($this->facts(), array_values($uses)));
        $this->assertSame(
            [[13, ViolationType::ModelTableElsewhere, 'messages', 'Core']],
            $actual,
        );
    }

    public function test_migrations_are_judged_across_domains_and_the_root_folder(): void
    {
        $name = '2026_01_01_000000_create_tasks_table.php';

        $faults = array_map(
            fn (Violation $violation) => [$violation->type, $violation->subject, $violation->owner],
            $this->validator()->migrationViolationsOf($this->facts(), $this->folder('RootMigrations')),
        );

        $this->assertEqualsCanonicalizing([
            [ViolationType::TableCreatedTwice, 'notes', $this->chatTasksMigration()],
            [ViolationType::MigrationNameTwice, $name, $this->chatTasksMigration()],
            [ViolationType::RootMigrationChangesDomainTable, 'tasks', 'Tasks'],
        ], $faults);
    }

    /**
     * @return list<array{int, ViolationType, string, string}>
     */
    private function violationKeys(string $fixture): array
    {
        $path = $this->folder($fixture);
        $uses = TableUseValidator::usesIn(array_intersect_key($this->facts(), [$path => true]));

        return $this->keys($this->validator()->violationsOf($this->facts(), $uses));
    }

    /**
     * @param  list<Violation>  $violations
     * @return list<array{int, ViolationType, string, string}>
     */
    private function keys(array $violations): array
    {
        return array_map(fn (Violation $violation) => $violation->key(), $violations);
    }

    /**
     * The facts of Core's migrations and of the fixture domains, which are the owners the rules judge against.
     *
     * @return array<string, list<mixed>>
     */
    private function facts(): array
    {
        $folders = [database_path('migrations'), base_path(self::TABLES)];

        return ArchitectureTester::findingsByFile(TableUseValidator::class, $folders);
    }

    private function validator(): TableUseValidator
    {
        return new TableUseValidator();
    }

    private function folder(string $path): string
    {
        return base_path(self::TABLES.'/'.$path);
    }

    private function chatTasksMigration(): string
    {
        return $this->folder('Chat/Database/Migrations/2026_01_01_000000_create_tasks_table.php');
    }
}
