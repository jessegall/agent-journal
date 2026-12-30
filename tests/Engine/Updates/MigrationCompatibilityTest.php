<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Updates\MigrationCompatibility;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Covers the migration operations that allow an old server to keep serving.
 */
#[CoversClass(MigrationCompatibility::class)]
#[TestSubject(MigrationCompatibility::class)]
final class MigrationCompatibilityTest extends EngineTestCase
{
    #[DataProvider('migrationFiles')]
    public function test_it_classifies_existing_migration_files(string $file, bool $allowsOldVersion): void
    {
        $files = app(Filesystem::class);
        $source = $files->get(base_path('database/migrations/'.$file));
        $compatibility = app(MigrationCompatibility::class);

        $this->assertSame($allowsOldVersion, $compatibility->allowsOldVersion($source));
    }

    /**
     * Gives examples of each kind of migration used by the installer.
     *
     * @return array<string, array{string, bool}>
     */
    public static function migrationFiles(): array
    {
        return [
            'new table with indexed columns' => ['2026_12_31_570004_create_bus_outbox_table.php', true],
            'new columns with constant defaults' => [
                '2026_12_13_110000_add_first_and_last_name_to_users_table.php',
                true,
            ],
            'index that blocks writes during the build' => [
                '2027_02_13_101670_index_the_latest_update_of_an_agents_runs.php',
                false,
            ],
            'drop an existing table' => ['2027_01_04_150000_drop_reminders_table.php', false],
            'rewrite existing data' => ['2026_12_31_181500_sign_everyone_out.php', false],
        ];
    }

    public function test_a_migration_that_says_why_the_old_version_can_go_on_beside_it_is_allowed(): void
    {
        $source = <<<'PHP'
            <?php
            use App\Engine\Updates\Attributes\RunsBesideOldVersion;
            use Illuminate\Database\Migrations\Migration;
            use Illuminate\Support\Facades\DB;
            return new %s class extends Migration {
                public function up(): void {
                    DB::statement('CREATE SCHEMA records');
                }
            };
            PHP;

        $marked = sprintf($source, "#[RunsBesideOldVersion('Only the new version reads it.')]");
        $unmarked = sprintf($source, '');
        $compatibility = app(MigrationCompatibility::class);

        $this->assertTrue($compatibility->allowsOldVersion($marked));
        $this->assertFalse($compatibility->allowsOldVersion($unmarked));
    }

    #[DataProvider('tableChanges')]
    public function test_it_requires_proof_for_operations_on_existing_tables(
        string $change,
        bool $inTransaction,
        bool $allowsOldVersion,
    ): void {
        $transaction = $inTransaction ? 'true' : 'false';

        $template = <<<'PHP'
            <?php
            use Illuminate\Database\Migrations\Migration;
            use Illuminate\Database\Schema\Blueprint;
            use Illuminate\Support\Facades\Schema;
            return new class extends Migration {
                public $withinTransaction = %s;
                public function up(): void {
                    Schema::table('records', static function (Blueprint $table): void {
                        %s
                    });
                }
                public function down(): void {
                    Schema::drop('records');
                }
            };
            PHP;

        $source = sprintf($template, $transaction, $change);
        $compatibility = app(MigrationCompatibility::class);

        $this->assertSame($allowsOldVersion, $compatibility->allowsOldVersion($source));
    }

    /**
     * Gives changes that can be judged from the migration and changes that need a hold.
     *
     * @return array<string, array{string, bool, bool}>
     */
    public static function tableChanges(): array
    {
        return [
            'nullable column' => ["\$table->jsonb('details')->nullable();", true, true],
            'required column' => ["\$table->string('name');", true, false],
            'renamed column' => ["\$table->renameColumn('name', 'title');", true, false],
            'changed column' => ["\$table->string('name')->nullable()->change();", true, false],
            'unknown expression' => ['$table->string(make_column())->nullable();', true, false],
            'concurrent index' => ["\$table->index('name')->online();", false, true],
            'concurrent index inside transaction' => ["\$table->index('name')->online();", true, false],
            'online unique index adds a constraint' => ["\$table->unique('name')->online();", false, false],
        ];
    }
}
