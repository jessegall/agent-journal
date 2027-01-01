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

    #[DataProvider('migrationsWithoutAMark')]
    public function test_it_sees_by_itself_that_these_migrations_hold_no_page(string $path): void
    {
        $source = app(Filesystem::class)->get(base_path($path));
        $compatibility = app(MigrationCompatibility::class);

        $this->assertTrue($compatibility->allowsOldVersion($source));
    }

    /**
     * Gives migrations that add only what is plainly safe.
     *
     * @return array<string, array{string}>
     */
    public static function migrationsWithoutAMark(): array
    {
        return [
            'create engine tables' => [
                'app/Engine/Dispatching/migrations/2027_03_30_100000_create_engine_tables.php',
            ],
            'create code comments table' => [
                'domain/Code/database/migrations/2028_01_03_110000_create_code_comments_table.php',
            ],
            'keep which agent dropped out' => [
                'domain/Core/Agents/database/migrations/2028_01_09_100000_keep_which_agent_dropped_out.php',
            ],
            'keep the protocol a machine named on its line' => [
                'domain/Machines/database/migrations/2027_03_28_100000_keep_the_protocol_a_machine_named_on_its_line.php',
            ],
            'keep the program an image was made for' => [
                'domain/Toolkits/database/migrations/2027_03_28_100000_keep_the_program_an_image_was_made_for.php',
            ],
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

    public function test_a_written_word_holds_the_pages_until_the_migration_says_so(): void
    {
        $source = <<<'PHP'
            <?php
            use App\Engine\Updates\Attributes\HoldsRequests;
            use App\Engine\Updates\Attributes\RunsBesideOldVersion;
            use Illuminate\Database\Migrations\Migration;
            use Illuminate\Support\Facades\DB;
            return new %s class extends Migration {
                public function up(): void {
                    DB::table('records')->update(['status' => %s]);
                }
            };
            PHP;

        $beside = "#[RunsBesideOldVersion('Only a few rows.')]";
        $compatibility = app(MigrationCompatibility::class);

        $this->assertFalse($compatibility->allowsOldVersion(sprintf($source, $beside, "'closed'")));
        $this->assertFalse($compatibility->allowsOldVersion(sprintf($source, $beside, 'Status::Closed->value')));
        $this->assertTrue($compatibility->allowsOldVersion(sprintf($source, $beside, '$status')));
        $this->assertFalse($compatibility->allowsOldVersion(sprintf($source, "#[HoldsRequests('Why.')]", '$status')));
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
            'online unique index on a column added empty' => [
                "\$table->string('name')->nullable();\n\$table->unique('name')->online();",
                false,
                true,
            ],
            'online unique index on a column with a value' => [
                "\$table->string('name')->default('a');\n\$table->unique('name')->online();",
                false,
                false,
            ],
            'online unique index beside an older column' => [
                "\$table->string('name')->nullable();\n\$table->unique(['id', 'name'])->online();",
                false,
                false,
            ],
            'unsigned columns' => [
                "\$table->unsignedInteger('a')->default(0);\n\$table->unsignedSmallInteger('b')->nullable();\n"
                    ."\$table->unsignedBigInteger('c')->nullable();",
                true,
                true,
            ],
            'column filled with the current time' => ["\$table->timestamp('seen_at')->useCurrent();", true, true],
            'named argument' => ["\$table->timestamp('seen_at', precision: 6)->nullable();", true, true],
            'table comment' => ["\$table->comment('What was seen.');", true, true],
        ];
    }
}
