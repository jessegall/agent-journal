<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Updates\Console\MigrationHoldCheck;
use Illuminate\Database\Migrations\MigrationRepositoryInterface;
use Illuminate\Database\Migrations\Migrator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/** Covers the migration hold decision made by the development updater. */
#[CoversClass(MigrationHoldCheck::class)]
#[TestSubject(MigrationHoldCheck::class)]
final class MigrationHoldCheckTest extends EngineTestCase
{
    #[DataProvider('migrationHistory')]
    public function test_it_checks_only_pending_migrations(array $applied, int $exitCode): void
    {
        $repository = $this->createStub(MigrationRepositoryInterface::class);
        $repository->method('getRan')->willReturn($applied);
        $migrator = $this->createStub(Migrator::class);
        $migrator->method('repositoryExists')->willReturn(true);
        $migrator->method('paths')->willReturn([]);
        $migrator->method('getRepository')->willReturn($repository);
        $migrator->method('getMigrationFiles')->willReturn([
            '2026_12_31_570004_create_bus_outbox_table' => base_path(
                'database/migrations/2026_12_31_570004_create_bus_outbox_table.php',
            ),
            '2027_01_04_150000_drop_reminders_table' => base_path(
                'database/migrations/2027_01_04_150000_drop_reminders_table.php',
            ),
        ]);
        $this->app->instance(Migrator::class, $migrator);

        $this->artisan('journal:migrations-can-roll')->assertExitCode($exitCode);
    }

    /**
     * Gives the migration history and the hold decision.
     *
     * @return array<string, array{list<string>, int}>
     */
    public static function migrationHistory(): array
    {
        return [
            'pending drop holds requests' => [[], 1],
            'pending create serves through the migration' => [['2027_01_04_150000_drop_reminders_table'], 0],
        ];
    }
}
