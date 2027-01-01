<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Extensions\ExtensionFiles;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * update.sh run for real to build an extension into an installation, against a docker that answers from recordings and a
 * journal that hands over the files of the extension.
 */
#[TestSubject('scripts/lib/extension-change.sh')]
final class ExtensionChangeScriptTest extends EngineTestCase
{
    private const string VERSION = '01mb0k8fad4barghyk0b5rgas3';

    private const string COMMIT = '9f2c9f2c9f2c9f2c9f2c9f2c9f2c9f2c9f2c9f2c';

    private const string PACKAGE = 'acme/box-labels';

    private const string MIGRATION = '2027_01_01_000000_create_box_labels_table';

    private const string CHANGE = '01mb0k8fad4barghyk0b5rgach';

    private const string FILES_CALL = 'compose exec -T app php artisan journal:extension-files '.self::VERSION.' '.self::CHANGE;

    private const string CHECK_CALL = 'run --rm --network none --name @ANY@ --label @ANY@'
        .' --memory 1g --memory-swap 1g --cpus 1 --pids-limit 512 --log-driver none --pull never --cap-drop ALL --security-opt no-new-privileges'
        .' -e JOURNAL_WITHOUT_DATABASE=yes -e @ANY@ journal-fake-app php artisan journal:check-extension --installing @ANY@';

    private const string BUILD_CALL = 'compose build';

    private const string KEEP_CALL = 'compose exec -T app php artisan journal:keep-extension-data '.self::VERSION;

    private const string DELETE_CALL = 'compose exec -T app php artisan journal:delete-extension-data '.self::VERSION;

    private RecordedDocker|null $docker = null;

    private int $recordings = 0;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_files_with_a_path_out_of_the_folder_are_refused_and_nothing_changes(): void
    {
        $this->installation();

        $this->journalHandsOver([
            'composer.json' => '{}',
            '../update.sh' => 'echo taken',
        ]);

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertNothingChanged();
        $this->assertStringNotContainsString('echo taken', (string) file_get_contents($this->folder().'/update.sh'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refusedPaths(): array
    {
        return [
            'absolute' => ['/tmp/a'],
            'dot step' => ['src/./a'],
            'parent step' => ['src/../../a'],
            'empty step' => ['src//a'],
            'dash' => ['src/-rf'],
            'quote' => ['src/a"b'],
            'space' => ['src/a b'],
        ];
    }

    #[DataProvider('refusedPaths')]
    public function test_a_path_that_is_not_plain_is_refused(string $path): void
    {
        $this->installation();
        $this->journalHandsOver($this->files() + [$path => 'x']);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertNothingChanged();
    }

    public function test_names_that_differ_only_in_capitals_are_refused(): void
    {
        $this->installation();

        $this->journalHandsOver($this->files() + [
            'src/Lib/a.php' => 'x',
            'src/lib/b.php' => 'y',
        ]);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertNothingChanged();
    }

    public function test_more_than_2000_files_are_refused(): void
    {
        $this->installation();

        $files = $this->files();

        for ($number = 0; $number < 2001; $number++) {
            $files["src/f{$number}"] = 'x';
        }

        $this->journalHandsOver($files);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertNothingChanged();
    }

    public function test_files_that_are_not_those_of_the_yes_are_refused(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files(), digest: str_repeat('a', 64));

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertNothingChanged();
    }

    public function test_a_journal_that_refuses_the_files_ends_the_change_with_its_answer(): void
    {
        $this->installation();

        $this->record(self::FILES_CALL, "Press Install again: there is no unused yes from the last hour.\n", 1);

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('no unused yes', $run->errorOutput);
        $this->assertSame('refused', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertNothingChanged();
    }

    public function test_the_extension_is_built_into_the_image_and_tried_with_nothing_around_it(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record(self::CHECK_CALL);

        $this->change();

        $calls = $this->docker()->calls();
        $check = preg_grep('/^run --rm --network none /', $calls);

        $this->assertContains(self::BUILD_CALL, $calls);
        $this->assertCount(1, $check);
        $this->assertStringNotContainsString('-v ', reset($check));
        $this->assertStringNotContainsString('--env-file', reset($check));
        $this->assertSame('box-labels', $this->noted('subject'));
    }

    public function test_an_extension_that_does_not_start_leaves_the_folder_and_images_as_they_were(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record(self::CHECK_CALL, "Two tools are named goals_create\n", 1);

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('check', $this->noted('reason'));
        $this->assertMatchesRegularExpression('/^fetch:\d+,build:\d+,back:\d+$/', $this->noted('times'));
        $this->assertSame('Two tools are named goals_create', $this->noted('detail'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertFileDoesNotExist($this->folder().'/.update/extension/ran');
        $this->assertContains('tag journal-fake-app:previous journal-fake-app', $this->docker()->calls());
        $this->assertDirectoryDoesNotExist($this->folder().'/.update/work');
        $this->assertNothingChanged();
    }

    public function test_a_first_try_that_docker_cannot_start_is_no_fault_of_the_extension(): void
    {
        $this->installation();

        $this->journalHandsOver($this->files());

        $refusal = 'docker: Error response from daemon: No such image';

        $this->docker()->respondOnceFrom($this->recordingOf(self::CHECK_CALL, $refusal, 125), self::CHECK_CALL);

        $this->assertTryDidNotRun($this->change(), $refusal);
    }

    public function test_a_comparison_that_cannot_start_is_no_change_outside_its_tables(): void
    {
        $this->installation();

        $this->journalHandsOver($this->files());

        $refusal = 'docker: Error response from daemon: cannot invoke';

        $this->theCopyMakesItsTable(tables: $refusal, tablesExit: 126);

        $this->assertTryDidNotRun($this->change(), $refusal);
    }

    public function test_tables_that_cannot_be_made_in_the_copy_are_no_change_outside_them(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(madeExit: 1);

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('load', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertNothingChanged();
    }

    public function test_a_load_that_cannot_start_is_no_fault_of_the_tables(): void
    {
        $this->installation();

        $this->journalHandsOver($this->files());

        $refusal = 'Error response from daemon: psql not found';

        $this->theCopyMakesItsTable(loadExit: 127, loadError: $refusal);

        $this->assertTryDidNotRun($this->change(), $refusal);
    }

    public function test_a_try_that_prints_without_end_is_cut_off_and_fails(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record(self::CHECK_CALL, str_repeat("x\n", 600_000));

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('check', $this->noted('reason'));
        $this->assertLessThan(1_200_000, strlen($run->output));
        $this->assertNothingChanged();
    }

    public function test_an_image_that_does_not_build_leaves_the_folder_as_it_was(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->failOnce(self::BUILD_CALL);

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertNothingChanged();
    }

    public function test_an_extension_that_fits_is_installed_and_only_its_tables_come_over_from_the_copy(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable();
        $this->keepTheStatements();

        $run = $this->change();

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);

        $list = (string) file_get_contents($this->folder().'/extensions/installed.json');
        $loaded = (string) file_get_contents($this->docker()->home.'/statements.sql');

        $this->assertStringContainsString('"version": "'.self::VERSION.'"', $list);
        $this->assertFileExists($this->folder().'/extensions/'.self::PACKAGE.'/src/BoxLabelsDomain.php');
        $this->assertStringContainsString('CREATE TABLE public.box_labels', $loaded);
        $this->assertStringContainsString('INSERT INTO public.migrations (migration, batch) VALUES', $loaded);
        $this->assertStringContainsString("'".self::MIGRATION."'", $loaded);
        $this->assertFileExists($this->folder().'/.installed-extensions');
        $this->assertDirectoryDoesNotExist($this->folder().'/.update/work');

        $calls = implode("\n", $this->docker()->calls());

        $this->assertStringNotContainsString('network create', $calls);
        $this->assertMatchesRegularExpression('/^run -d .* --network none .*--auth-host=scram-sha-256/m', $calls);
        $this->assertMatchesRegularExpression('/^run --rm -i .* --network container:journal/m', $calls);
        $this->assertDoesNotMatchRegularExpression('/^run .*(-v |--env-file)/m', $calls);
        $this->assertStringContainsString('journal:keep-extension-tables '.self::VERSION.' box_labels', $calls);
    }

    public function test_the_copy_gets_the_role_and_the_shell_database_before_the_backup(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable();

        $this->change();

        $calls = $this->docker()->calls();
        $role = $this->positionOf($calls, 'CREATE ROLE "journal_hooks"');
        $shell = $this->positionOf($calls, 'CREATE DATABASE "journal_shell"');
        $load = $this->positionOf($calls, 'psql -q -X -v ON_ERROR_STOP=1 -U journal_copy_admin -d journal');

        $this->assertLessThan($load, $role);
        $this->assertLessThan($load, $shell);
    }

    public function test_the_copy_holds_the_database_of_the_shell_before_anything_reads_it(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable();

        $this->change();

        $calls = $this->docker()->calls();
        $dump = $this->positionOf($calls, 'pg_dump -U journal -d journal_shell');
        $load = $this->positionOf($calls, 'psql -q -X -v ON_ERROR_STOP=1 -U journal_copy_admin -d journal_shell');
        $snapshot = $this->positionOf($calls, 'journal:snapshot-extension-copy');

        $this->assertLessThan($load, $dump);
        $this->assertLessThan($snapshot, $load);
    }

    public function test_the_journals_user_of_the_copy_is_kept_out_while_the_copy_is_compared(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable();

        $this->change();

        $calls = $this->docker()->calls();
        $out = $this->positionOf($calls, 'ALTER ROLE "journal" NOLOGIN');
        $compare = $this->positionOf($calls, 'journal:compare-extension-copy');
        $in = $this->positionOf($calls, 'ALTER ROLE "journal" LOGIN');

        $this->assertLessThan($compare, $out);
        $this->assertLessThan($compare, $this->positionOf($calls, 'ALTER ROLE "journal_hooks" NOLOGIN'));
        $this->assertLessThan($compare, $this->positionOf($calls, 'WHERE pid <> pg_backend_pid()'));
        $this->assertLessThan($in, $compare);
        $this->assertLessThan($this->positionOf($calls, 'pg_dump --no-owner'), $in);
    }

    public function test_a_kept_table_goes_back_only_where_its_place_is_free(): void
    {
        $this->installation();

        $this->journalHandsOver($this->files());

        $this->docker()->respond([
            'compose',
            'exec',
            '-T',
            'postgres',
            'psql',
            '-q',
            '-X',
            '-tA',
            '-v',
            'ON_ERROR_STOP=1',
            '-U',
            'journal',
            '-d',
            'journal',
            '-c',
            "SELECT tablename FROM pg_tables WHERE schemaname = 'public' AND tablename IN ('box_labels')",
        ],
            "box_labels\n");

        $this->theCopyMakesItsTable(loadExit: 1);
        $this->keepTheStatements();

        $this->assertFalse($this->change()->hasSucceeded());

        $statements = (string) file_get_contents($this->docker()->home.'/statements.sql');

        $this->assertStringContainsString("IF to_regclass('public.box_labels') IS NULL THEN ALTER TABLE", $statements);
        $this->assertStringContainsString('CREATE SCHEMA IF NOT EXISTS journal_extension_kept;', $statements);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function stoppedCalls(): array
    {
        return [
            'the build' => ['"compose build"'],
            'the first try' => ['*journal:check-extension*'],
        ];
    }

    #[DataProvider('stoppedCalls')]
    public function test_stop_while_a_step_runs_says_stopped(string $pattern): void
    {
        $this->installation();

        $this->journalHandsOver($this->files());

        mkdir($this->folder().'/.update/requests', 0777, true);

        $this->wrapDocker(
            "case \"$*\" in {$pattern}) echo \"\$JOURNAL_EXTENSION_CHANGE_ID\" > '{$this->folder()}/.update/requests/extension-stop'; exit 1 ;; esac",
        );

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('stopped', $this->noted('reason'));
    }

    public function test_a_machine_without_iconv_still_notes_what_happened(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record(self::CHECK_CALL, "Two tools are named goals_create\n", 1);
        $this->docker()->removeTool('iconv');

        $this->change();

        $this->assertSame('check', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
    }

    public function test_a_change_outside_its_own_tables_is_refused(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable("refused\ttrigger public.users.spy\n", 1);

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('tables', $this->noted('reason'));
        $this->assertSame('trigger public.users.spy;', $this->noted('detail'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertNothingChanged();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignNames(): array
    {
        return [
            'a table of the journal' => ["table\tsetting_values\n"],
            'a table that only begins alike' => ["table\tbox_labelsx\n"],
            'a sequence of the journal' => ["sequence\tusers_id_seq\n"],
            'a table of the journal that is gone' => ["gone\tusers\n"],
            'a migration of the journal' => ["migration\t2026_12_10_700000_create_users_table\n"],
        ];
    }

    #[DataProvider('foreignNames')]
    public function test_a_name_that_does_not_follow_from_the_extension_ends_the_change(string $line): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable("migration\t".self::MIGRATION."\ntable\tbox_labels\n{$line}");

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('tables', $this->noted('reason'));
        $this->assertStringNotContainsString('--single-transaction', implode("\n", $this->docker()->calls()));
        $this->assertNothingChanged();
    }

    public function test_a_page_that_fails_ends_the_install_and_names_it(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(pages: "failed\t/box-labels\tCall to undefined method\n", pagesExit: 1);

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('page', $this->noted('reason'));
        $this->assertSame('/box-labels: Call to undefined method', $this->noted('detail'));
        $this->assertNothingChanged();
    }

    public function test_tables_that_do_not_go_in_leave_the_journal_without_them(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(loadExit: 1, loaded: '0');

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('load', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertNothingChanged();
    }

    public function test_the_dump_goes_in_as_a_user_of_its_own_and_a_failed_load_says_the_extension_ran(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(loadExit: 1);
        $this->keepTheStatements();

        $run = $this->change();

        $calls = implode("\n", $this->docker()->calls());
        $statements = (string) file_get_contents($this->docker()->home.'/statements.sql');

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('--single-transaction -U journal_extension_load -d journal', $calls);
        $this->assertStringContainsString('REVOKE USAGE ON LANGUAGE sql, plpgsql FROM PUBLIC;', $statements);
        $this->assertStringContainsString('GRANT USAGE ON LANGUAGE sql, plpgsql TO PUBLIC;', $statements);
        $this->assertStringContainsString("WHERE usename = 'journal_extension_load'", $statements);
        $this->assertStringContainsString('GRANT USAGE, CREATE ON SCHEMA public TO journal_extension_load;', $statements);
        $this->assertStringContainsString('DROP ROLE journal_extension_load;', $statements);
        $this->assertSame('yes', $this->noted('ran'));
        $this->assertSame('yes', $this->noted('back'));
    }

    public function test_an_update_without_a_new_migration_stops_no_writer(): void
    {
        $this->installedExtension();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(tables: "table\tbox_labels\n");
        $this->keepTheStatements();

        $run = $this->change();

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);

        $calls = implode("\n", $this->docker()->calls());

        $this->assertStringNotContainsString('artisan down', $calls);
        $this->assertStringNotContainsString('-U journal_extension_load', $calls);
        $this->assertStringContainsString(
            'DROP SCHEMA IF EXISTS journal_extension_kept CASCADE;',
            (string) file_get_contents($this->docker()->home.'/statements.sql'),
        );
    }

    public function test_a_row_written_after_the_try_is_in_the_new_tables_too(): void
    {
        $this->installedExtension();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(loaded: '1');

        // A row is written just before new work waits; a backup holds the rows of its moment, and each copy takes one.
        $this->wrapDocker(<<<'SH'
            case "$*" in
                'compose exec -T app php artisan down') echo 'row written after the try' >> "$HOME/rows" ;;
                *'postgres pg_dump -U journal -d journal' | *'postgres pg_dump -U journal -d journal '*)
                    cat "$HOME/rows" 2> /dev/null ;;
                'exec -i '*'-U journal_copy_admin -d journal')
                    { echo '--- copy'; cat; } >> "$HOME/copies"
                    "$HOME/recorded/docker" "$@" < /dev/null
                    exit $? ;;
            esac
            SH);

        $run = $this->change();

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);

        $copies = explode('--- copy', (string) file_get_contents($this->docker()->home.'/copies'));
        $calls = $this->docker()->calls();

        $this->assertCount(3, $copies);
        $this->assertStringNotContainsString('row written after the try', $copies[1]);
        $this->assertStringContainsString('row written after the try', $copies[2]);
        $this->assertLessThan(
            $this->positionOf($calls, '-U journal_extension_load'),
            $this->positionOf($calls, 'compose exec -T app php artisan down'),
        );
        $this->assertContains('compose exec -T app php artisan up', $calls);
    }

    public function test_a_journal_that_does_not_open_after_the_switch_keeps_the_change_until_it_does(): void
    {
        $this->installedExtension();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(loaded: '1');

        $this->failOnce('compose exec -T app php artisan up');
        $this->failOnce('compose exec -T app php artisan up');

        foreach ([$this->change(), $this->change(['JOURNAL_EXTENSION_CHANGE' => 'recover'])] as $run) {
            $this->assertFalse($run->hasSucceeded(), $run->output);
            $this->assertSame('release', $this->noted('reason'));
            $this->assertFileExists($this->folder().'/.update/work/held');
        }

        $run = $this->change(['JOURNAL_EXTENSION_CHANGE' => 'recover']);

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertDirectoryDoesNotExist($this->folder().'/.update/work');
        $this->assertFileDoesNotExist($this->folder().'/.update/extension/reason');

        $loads = array_filter($this->docker()->calls(), static fn (string $call): bool => str_contains($call, '-U journal_extension_load'));

        $this->assertCount(1, $loads);
    }

    public function test_an_update_that_fails_while_work_waits_moves_the_old_tables_back_and_lets_work_in(): void
    {
        $this->installedExtension();
        $this->journalHandsOver($this->files());
        $this->theJournalHolds(['box_labels'], ['box_labels']);
        $this->theCopyMakesItsTable(loadExit: 1);
        $this->keepTheStatements();

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('load', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertStringContainsString(
            "IF to_regclass('public.box_labels') IS NULL THEN ALTER TABLE",
            (string) file_get_contents($this->docker()->home.'/statements.sql'),
        );
        $this->assertContains('compose exec -T app php artisan up', $this->docker()->calls());
    }

    public function test_a_table_the_new_version_drops_stands_aside_with_the_others(): void
    {
        $this->installedExtension();
        $this->journalHandsOver($this->files());
        $this->theJournalHolds(['box_labels', 'box_labels_old'], ['box_labels', 'box_labels_old']);
        $this->theCopyMakesItsTable(
            "migration\t".self::MIGRATION."\ntable\tbox_labels\ngone\tbox_labels_old\n",
            loaded: '1',
        );
        $this->keepTheStatements();

        $run = $this->change();

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertStringContainsString(
            'ALTER TABLE public.box_labels_old SET SCHEMA journal_extension_kept;',
            (string) file_get_contents($this->docker()->home.'/statements.sql'),
        );
    }

    public function test_a_new_app_that_never_gets_healthy_drops_the_tables_and_says_the_extension_ran(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(loaded: '1');
        $this->keepTheStatements();

        $this->failOnce('compose up -d --no-deps --no-recreate --scale app=2 app');
        $this->failOnce('compose up -d --no-deps --no-recreate --scale app=2 app');

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('start', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('ran'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertStringContainsString(__('core.terminal_texts.update.extension_ran_back'), $run->errorOutput);
        $this->assertStringNotContainsString('journal:keep-extension-tables', implode("\n", $this->docker()->calls()));

        $this->assertStringContainsString(
            'DROP TABLE IF EXISTS public.box_labels',
            (string) file_get_contents($this->docker()->home.'/statements.sql'),
        );

        $this->assertNothingChanged();
    }

    public function test_an_image_the_build_would_throw_away_comes_back_by_its_tag(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record(self::CHECK_CALL, "Two tools are named goals_create\n", 1);

        // Docker lets go of the image of before once a build takes its name, unless a tag made first holds it.
        $this->wrapDocker(<<<'SH'
            case "$*" in
                'tag journal-fake-app journal-fake-app:previous') : > "$HOME/held" ;;
                'tag journal-fake-app:previous journal-fake-app' | 'tag sha256:journal-fake-app journal-fake-app')
                    [ -f "$HOME/held" ] || exit 1 ;;
            esac
            SH);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('yes', $this->noted('back'));
        $this->assertContains('image rm journal-fake-app:previous', $this->docker()->calls());
    }

    public function test_a_second_try_to_put_back_keeps_why_the_change_failed(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());

        $this->failOnce(self::BUILD_CALL);
        $this->failOnce('tag journal-fake-app:previous journal-fake-app');

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertFileDoesNotExist($this->folder().'/.update/extension/back');

        $run = $this->docker()->run($this->folder().'/update.sh', ['JOURNAL_EXTENSION_CHANGE' => 'recover']);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame('build', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
    }

    public function test_an_image_that_cannot_be_put_back_is_not_called_back(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record(self::CHECK_CALL, "Two tools are named goals_create\n", 1);
        $this->failOnce('tag journal-fake-app:previous journal-fake-app');

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertFileDoesNotExist($this->folder().'/.update/extension/back');
        $this->assertFileDoesNotExist($this->folder().'/.update/extension/ran');
        $this->assertDirectoryExists($this->folder().'/.update/work');
    }

    public function test_an_extension_that_ran_and_cannot_be_put_back_says_only_that_it_ran(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(loadExit: 1);
        $this->failOnce('tag journal-fake-app:previous journal-fake-app');

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('yes', $this->noted('ran'));
        $this->assertFileDoesNotExist($this->folder().'/.update/extension/back');
    }

    public function test_a_machine_without_room_ends_the_change_with_everything_back(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record('info --format {{.DockerRootDir}}', $this->docker()->home."\n");

        $this->docker()->removeTool('df');
        $this->docker()->addExecutable('df', "#!/bin/sh\necho head\necho '/dev/disk 100 99 1024 99% /'\n");

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('space', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertNothingChanged();
    }

    public function test_a_step_that_fills_the_disk_is_ended(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record('info --format {{.DockerRootDir}}', $this->docker()->home."\n");
        $this->docker()->removeTool('df');

        $this->docker()->addExecutable('df', <<<'SH'
            #!/bin/sh
            free=99999999
            [ ! -f "$HOME/looked" ] || free=1024
            : > "$HOME/looked"
            echo head
            echo "/dev/disk 100000000 99 $free 9% /"

            SH);

        $this->docker()->holdAt(self::BUILD_CALL);

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('space', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertNothingChanged();
    }

    public function test_a_k3s_without_a_file_of_settings_still_names_the_folder_whose_disk_is_watched(): void
    {
        $script = base_path('scripts/lib/disk-room.sh');
        $named = Process::env(['JOURNAL_K3S_DATA' => false])
            ->run(['sh', '-ec', '. "$0"; folder=$(print_k3s_data); [ -d "$folder" ]', $script]);

        $this->assertTrue($named->successful(), $named->errorOutput());
    }

    public function test_a_step_goes_on_with_less_room_than_it_needed_to_start(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record('info --format {{.DockerRootDir}}', $this->docker()->home."\n");
        $this->docker()->removeTool('df');

        $this->docker()->addExecutable('df', <<<'SH'
            #!/bin/sh
            free=99999999
            [ ! -f "$HOME/looked" ] || free=2097152
            : > "$HOME/looked"
            echo head
            echo "/dev/disk 100000000 99 $free 9% /"

            SH);

        $this->docker()->holdAt(self::BUILD_CALL);

        $this->assertFalse($this->change(['JOURNAL_EXTENSION_STEP_SECONDS' => '30'])->hasSucceeded());
        $this->assertSame('build', $this->noted('reason'));
    }

    public function test_where_dockers_folder_cannot_be_read_the_copy_says_how_much_room_is_left(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record('info --format {{.DockerRootDir}}', "/nowhere\n");

        $this->wrapDocker(<<<'SH'
            case "$*" in *'df -Pk /var/lib/postgresql') echo head; echo '/dev/disk 100 99 1024 9% /'; exit 0 ;; esac
            SH);

        $this->docker()->holdAt(self::BUILD_CALL);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('space', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
    }

    public function test_a_journal_that_never_hands_over_the_files_is_given_up(): void
    {
        $this->installation();

        $this->docker()->holdAt(self::FILES_CALL);

        $run = $this->change(['JOURNAL_EXTENSION_STEP_SECONDS' => '20']);

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('refused', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertNothingChanged();
    }

    public function test_what_a_try_prints_is_kept_as_plain_text_in_whole_letters(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record(self::CHECK_CALL, str_repeat('a', 499)."é\e[2J\n", 1);

        $run = $this->change();

        $this->assertSame(str_repeat('a', 499), $this->noted('detail'));
        $this->assertStringNotContainsString("\e", $run->output);
    }

    #[TestWith(['01mb0k8fad4barghyk0b5rgaaa'."\n"])]
    #[TestWith(['01mb0k8fad'])]
    public function test_a_stop_file_that_does_not_name_this_change_whole_stops_nothing(string $written): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->record(self::CHECK_CALL, "Two tools are named goals_create\n", 1);

        mkdir($this->folder().'/.update/requests', 0777, true);
        file_put_contents($this->folder().'/.update/requests/extension-stop', $written);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('check', $this->noted('reason'));
    }

    public function test_stop_ends_the_change_before_the_next_step(): void
    {
        $this->installation();

        $this->journalHandsOver($this->files());

        mkdir($this->folder().'/.update/requests', 0777, true);

        file_put_contents($this->folder().'/.update/requests/extension-stop', self::CHANGE."\n");

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('stopped', $this->noted('reason'));
        $this->assertNothingChanged();
    }

    public function test_stop_ends_an_extension_that_does_not_listen_to_it(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());

        mkdir($this->folder().'/.update/requests', 0777, true);

        $this->wrapDocker(<<<'SH'
            case "$*" in
                'rm -f -v '*-check) touch "$HOME/removed"; exit 0 ;;
                'run --rm '*journal:check-extension*)
                    trap '' TERM
                    rm -f "$HOME/removed"
                    echo "$JOURNAL_EXTENSION_CHANGE_ID" > "$HOME/journal/.update/requests/extension-stop"
                    until [ -f "$HOME/removed" ]; do sleep 0.02; done
                    exit 137 ;;
            esac
            SH);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('stopped', $this->noted('reason'));
        $this->assertNothingChanged();
    }

    public function test_a_change_cut_off_after_its_tables_went_in_is_put_back_by_a_recovery(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(loaded: '1');
        $this->keepTheStatements();
        $this->docker()->cutAt('compose up -d --no-deps --no-recreate --scale app=2 app');

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertFileExists($this->folder().'/extensions/installed.json');

        $run = $this->docker()->run($this->folder().'/update.sh', ['JOURNAL_EXTENSION_CHANGE' => 'recover']);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame('interrupted', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertStringContainsString(__('core.terminal_texts.update.extension_interrupted'), $run->errorOutput);

        $this->assertStringContainsString(
            'DROP TABLE IF EXISTS public.box_labels',
            (string) file_get_contents($this->docker()->home.'/statements.sql'),
        );

        $this->assertNothingChanged();
    }

    public function test_a_change_cut_off_once_the_new_version_runs_is_finished_by_a_recovery(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(loaded: '1');

        $keep = 'compose exec -T app php artisan journal:keep-extension-tables '.self::VERSION.' box_labels';

        $this->docker()->cutAt($keep);

        $this->assertFalse($this->change()->hasSucceeded());

        $run = $this->docker()->run($this->folder().'/update.sh', ['JOURNAL_EXTENSION_CHANGE' => 'recover']);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertFileExists($this->folder().'/extensions/installed.json');
        $this->assertFileDoesNotExist($this->folder().'/.update/extension/reason');
        $this->assertCount(2, array_keys($this->docker()->calls(), $keep, true));
    }

    public function test_tables_the_journal_did_not_note_are_noted_before_the_next_change(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(loaded: '1');

        $keep = 'compose exec -T app php artisan journal:keep-extension-tables '.self::VERSION.' box_labels';

        $this->failOnce($keep);
        $this->journalHandsOverTheRemoval('keep');
        $this->record(self::KEEP_CALL);

        $this->assertTrue($this->change()->hasSucceeded());
        $this->assertFileExists($this->folder().'/.update/unnoted/tables-'.self::VERSION);

        $this->uninstall('keep');

        $calls = $this->docker()->calls();

        $this->assertCount(2, array_keys($calls, $keep, true));
        $this->assertFileDoesNotExist($this->folder().'/.update/unnoted/tables-'.self::VERSION);

        $this->assertGreaterThan(
            array_keys($calls, $keep, true)[1],
            $this->positionOf($calls, 'journal:extension-removal'),
        );
    }

    public function test_a_cut_at_the_stop_of_the_old_app_ends_as_an_install_and_not_a_failure(): void
    {
        $this->installation();
        $this->journalHandsOver($this->files());
        $this->theCopyMakesItsTable(loaded: '1');
        $this->docker()->cutAt('stop 1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d7e8f9a0b1c2d3e4f5a6b7c8d9e0f1a2b');

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('start', $this->noted('reason'));

        $run = $this->docker()->run($this->folder().'/update.sh', ['JOURNAL_EXTENSION_CHANGE' => 'recover']);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertFileDoesNotExist($this->folder().'/.update/extension/reason');
        $this->assertDirectoryDoesNotExist($this->folder().'/.update/work');
    }

    public function test_an_uninstall_that_keeps_the_data_builds_without_it_and_notes_that_the_data_is_kept(): void
    {
        $this->installedExtension();
        $this->journalHandsOverTheRemoval('keep');

        $this->record(self::CHECK_CALL);
        $this->record(self::KEEP_CALL);

        $run = $this->uninstall('keep');

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertExtensionIsOut();
        $this->assertContains(self::BUILD_CALL, $this->docker()->calls());
        $this->assertContains(self::KEEP_CALL, $this->docker()->calls());
        $this->assertNotContains(self::DELETE_CALL, $this->docker()->calls());
        $this->assertStringContainsString('Uninstalling extension', $run->output);
        $this->assertStringNotContainsString('Installing extension', $run->output);
    }

    public function test_an_uninstall_that_deletes_the_data_does_so_after_the_new_version_runs(): void
    {
        $this->installedExtension();
        $this->journalHandsOverTheRemoval('delete');

        $this->record(self::CHECK_CALL);
        $this->record(self::KEEP_CALL);
        $this->record(self::DELETE_CALL);

        $run = $this->uninstall('delete');

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);

        $calls = $this->docker()->calls();

        $this->assertGreaterThan($this->positionOf($calls, self::BUILD_CALL), $this->positionOf($calls, self::DELETE_CALL));
        $this->assertGreaterThan($this->positionOf($calls, self::KEEP_CALL), $this->positionOf($calls, self::DELETE_CALL));
        $this->assertStringContainsString('Deleting data', $run->output);
    }

    public function test_a_delete_that_fails_says_so_and_leaves_the_extension_out(): void
    {
        $this->installedExtension();
        $this->journalHandsOverTheRemoval('delete');

        $this->record(self::CHECK_CALL);
        $this->record(self::KEEP_CALL);
        $this->record(self::DELETE_CALL, '', 1);

        $run = $this->uninstall('delete');

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('delete', $this->noted('reason'));
        $this->assertExtensionIsOut();
    }

    #[TestWith(['', 'delete'])]
    #[TestWith(['deleted', ''])]
    public function test_a_delete_cut_off_is_reported_by_what_the_journal_committed(string $answer, string $reason): void
    {
        $this->installedExtension();
        $this->journalHandsOverTheRemoval('delete');

        $this->record(self::CHECK_CALL);
        $this->record(self::KEEP_CALL);

        $this->docker()->cutAt(self::DELETE_CALL);

        $this->assertFalse($this->uninstall('delete')->hasSucceeded());

        $this->docker()->respondOnceFrom($this->recordingOf(self::KEEP_CALL, $answer, 0), self::KEEP_CALL);

        $run = $this->docker()->run($this->folder().'/update.sh', ['JOURNAL_EXTENSION_CHANGE' => 'recover']);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame($reason === 'delete', is_file($this->folder().'/.update/extension/reason'));
    }

    public function test_an_uninstall_that_does_not_build_leaves_the_extension_installed(): void
    {
        $this->installedExtension();
        $this->journalHandsOverTheRemoval('delete');
        $this->failOnce(self::BUILD_CALL);

        $run = $this->uninstall('delete');

        $this->assertFalse($run->hasSucceeded());
        $this->assertFileExists($this->folder().'/extensions/'.self::PACKAGE.'/composer.json');
        $this->assertNotContains(self::DELETE_CALL, $this->docker()->calls());
    }

    public function test_a_yes_to_keeping_is_never_taken_for_a_yes_to_deleting(): void
    {
        $this->installedExtension();

        $this->journalHandsOverTheRemoval('keep');

        $run = $this->uninstall('delete');

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('refused', $this->noted('reason'));
        $this->assertFileExists($this->folder().'/extensions/'.self::PACKAGE.'/composer.json');
    }

    public function test_removing_one_from_the_machine_asks_the_journal_nothing(): void
    {
        $this->installedExtension();

        $this->record(self::CHECK_CALL);

        $run = $this->docker()->run($this->folder().'/update.sh', [
            'JOURNAL_EXTENSION_CHANGE' => 'remove '.self::PACKAGE,
            'JOURNAL_EXTENSION_BEAT' => '0.05',
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertExtensionIsOut();
        $this->assertSame([], preg_grep('/php artisan journal:(extension|keep|delete)-/', $this->docker()->calls()));
    }

    /**
     * Has the journal answer that it holds these of the tables it is asked about.
     *
     * @param  list<string>  $asked
     * @param  list<string>  $held
     */
    private function theJournalHolds(array $asked, array $held): void
    {
        $names = implode(', ', array_map(static fn (string $name): string => "'{$name}'", $asked));

        $this->docker()->respond(
            ['compose', 'exec', '-T', 'postgres', 'psql', '-q', '-X', '-tA', '-v', 'ON_ERROR_STOP=1', '-U',
                'journal', '-d', 'journal', '-c',
                "SELECT tablename FROM pg_tables WHERE schemaname = 'public' AND tablename IN ({$names})"],
            implode("\n", $held)."\n",
        );
    }

    /**
     * An installation that holds the extension.
     */
    private function installedExtension(): void
    {
        $this->installation();

        $folder = $this->folder().'/extensions';

        mkdir("{$folder}/".self::PACKAGE, 0777, true);

        file_put_contents("{$folder}/".self::PACKAGE.'/composer.json', '{}');
        file_put_contents("{$folder}/installed.json", json_encode(['extensions' => [['package' => self::PACKAGE]]]));
    }

    /**
     * @param  string  $data
     * @return void
     */
    private function journalHandsOverTheRemoval(string $data): void
    {
        $this->record(
            'compose exec -T app php artisan journal:extension-removal '.self::VERSION.' '.self::CHANGE,
            "@package\t".self::PACKAGE."\n@key\tbox-labels\n@data\t{$data}\n@backup\tyes\n",
        );
    }

    /**
     * @param  string  $data
     * @return ShellRun
     */
    private function uninstall(string $data): ShellRun
    {
        return $this->change(['JOURNAL_EXTENSION_CHANGE' => "uninstall-{$data} ".self::VERSION]);
    }

    /**
     * @return void
     */
    private function assertExtensionIsOut(): void
    {
        $this->assertDirectoryDoesNotExist($this->folder().'/extensions/acme');

        $this->assertStringNotContainsString(
            self::PACKAGE,
            (string) file_get_contents($this->folder().'/extensions/installed.json'),
        );
    }

    /**
     * The calls of the copy and of the switch, for an extension with one table of one migration.
     */
    private function theCopyMakesItsTable(
        string $tables = "migration\t".self::MIGRATION."\ntable\tbox_labels\n",
        int $tablesExit = 0,
        string $pages = '',
        int $pagesExit = 0,
        int $loadExit = 0,
        string $loaded = '0',
        string $loadError = '',
        int $madeExit = 0,
    ): void {
        $this->record(self::CHECK_CALL);

        $admin = 'journal_copy_admin';

        $this->docker()->respond(['rm', '-f', '-v', '@ANY@']);

        $this->docker()->respond(['run', '-d', '--name', '@ANY@', '--network', 'none', '--memory', '2g',
            '--memory-swap', '2g', '--cpus', '1', '--pids-limit', '512', '--log-driver', 'none', '--label', '@ANY@',
            '-e', "POSTGRES_USER={$admin}",
            '-e', 'POSTGRES_INITDB_ARGS=--auth-host=scram-sha-256', '-e', '@ANY@', 'postgres:17'], "id\n");

        $this->docker()->respond(['exec', '@ANY@', 'pg_isready', '-q', '-h', '127.0.0.1', '-U', $admin]);

        $this->docker()->respond([
            'exec',
            '-e',
            'PGOPTIONS=--client-min-messages=warning',
            '@ANY@',
            'psql',
            '-q',
            '-X',
            '-v',
            'ON_ERROR_STOP=1',
            '-U',
            $admin,
            '-d',
            'postgres',
            '-c',
            '@ANY@',
        ]);

        $this->docker()->respond([
            'exec',
            '-i',
            '@ANY@',
            'psql',
            '-q',
            '-X',
            '-v',
            'ON_ERROR_STOP=1',
            '-U',
            $admin,
            '-d',
            'journal',
        ]);

        $this->docker()->respond([
            'compose',
            'exec',
            '-T',
            'postgres',
            'pg_dump',
            '-U',
            'journal',
            '-d',
            'journal_shell',
        ],
            "CREATE TABLE public.shell_dynamic_learned_classifications ();\n");

        $this->docker()->respond([
            'exec',
            '-i',
            '@ANY@',
            'psql',
            '-q',
            '-X',
            '-v',
            'ON_ERROR_STOP=1',
            '-U',
            $admin,
            '-d',
            'journal_shell',
        ]);

        $this->docker()->respond([
            'exec',
            '@ANY@',
            'psql',
            '-q',
            '-X',
            '-v',
            'ON_ERROR_STOP=1',
            '-U',
            $admin,
            '-d',
            'journal',
            '-c',
            'GRANT SELECT ON public.migrations TO journal_copy_look',
        ]);

        $before = $this->inCopy('sha256:journal-fake-app', $admin, ['JOURNAL_EXTENSIONS_OFF=all']);

        $after = $this->inCopy(
            'sha256:journal-fake-app',
            'journal_copy_look',
            ['JOURNAL_EXTENSIONS_OFF=all', 'JOURNAL_WITHOUT_DATABASE=yes'],
        );

        $extension = $this->inCopy('journal-fake-app', 'journal');

        $this->docker()->respond([...$before, 'journal:snapshot-extension-copy'], "{}\n");
        $this->docker()->respond([...$extension, 'journal:install-extension-tables'], "Running migrations.\n", $madeExit);
        $this->docker()->respond([...$after, 'journal:compare-extension-copy', self::PACKAGE], $tables, $tablesExit);

        $this->docker()->respond(['exec', '@ANY@', 'pg_dump', '--no-owner', '--no-privileges', '-U', 'journal', '-d',
            'journal', '-t', 'public.box_labels'], "CREATE TABLE public.box_labels ();\n-- PostgreSQL database dump complete\n");

        $this->docker()->respond([...$extension, 'journal:open-pages', self::VERSION], $pages, $pagesExit);

        $query = [
            'compose',
            'exec',
            '-T',
            'postgres',
            'psql',
            '-q',
            '-X',
            '-tA',
            '-v',
            'ON_ERROR_STOP=1',
            '-U',
            'journal',
            '-d',
            'journal',
            '-c',
        ];

        $this->docker()->respond(
            [...$query, "SELECT count(*) FROM public.migrations WHERE migration IN ('".self::MIGRATION."')"],
            "{$loaded}\n",
        );

        $this->docker()->respond([...$query, '@ANY@']);

        $psql = ['psql', '-q', '-X', '-v', 'ON_ERROR_STOP=1', '--single-transaction', '-U'];
        $database = ['compose', 'exec', '-T', 'postgres'];

        $this->docker()->respond([...$database, 'env', 'PGOPTIONS=-c statement_timeout=600000', ...$psql,
            'journal_extension_load', '-d', 'journal'], '', $loadExit, $loadError);

        $this->docker()->respond([...$database, ...$psql, 'journal', '-d', 'journal']);

        $this->record('compose exec -T app php artisan journal:keep-extension-tables '.self::VERSION.' box_labels');
    }

    /**
     * The arguments of a command of an image in the copy, up to the command.
     *
     * @param  string  $image
     * @param  string  $user
     * @param  list<string>  $settings  what is set for this command alone
     * @return list<string>
     */
    private function inCopy(string $image, string $user, array $settings = []): array
    {
        $own = [];

        foreach ($settings as $setting) {
            array_push($own, '-e', $setting);
        }

        return [
            'run',
            '--rm',
            '-i',
            '--name',
            '@ANY@',
            '--network',
            '@ANY@',
            '--memory',
            '1g',
            '--memory-swap',
            '1g',
            '--cpus',
            '1',
            '--pids-limit',
            '512',
            '--log-driver',
            'none',
            '--pull',
            'never',
            '--cap-drop',
            'ALL',
            '--security-opt',
            'no-new-privileges',
            '--label',
            '@ANY@',
            ...$own,
            '-e',
            'APP_ENV=production',
            '-e',
            'APP_DEBUG=false',
            '-e',
            '@ANY@',
            '-e',
            'DB_CONNECTION=pgsql',
            '-e',
            'DB_HOST=127.0.0.1',
            '-e',
            'DB_PORT=5432',
            '-e',
            'DB_DATABASE=journal',
            '-e',
            "DB_USERNAME={$user}",
            '-e',
            '@ANY@',
            '-e',
            'CACHE_STORE=array',
            '-e',
            'SESSION_DRIVER=array',
            '-e',
            'BROADCAST_CONNECTION=log',
            '-e',
            'APP_MAINTENANCE_DRIVER=file',
            $image,
            'php',
            'artisan',
        ];
    }

    /**
     * Keeps what the script feeds the journal's database, which the recorded docker does not read.
     */
    private function keepTheStatements(): void
    {
        $this->wrapDocker('case "$*" in *--single-transaction*) cat >> "$HOME/statements.sql" ;; esac');
    }

    /**
     * Has docker do this before it answers from its recordings.
     */
    private function wrapDocker(string $first): void
    {
        $home = $this->docker()->home;

        // The recorded docker knows its calls by its own name, so it keeps it.
        mkdir("{$home}/recorded");

        rename("{$home}/bin/docker", "{$home}/recorded/docker");

        $this->docker()->addExecutable('docker', "#!/bin/sh\n{$first}\nexec \"\$HOME/recorded/docker\" \"\$@\"\n");
    }

    /**
     * @param  list<string>  $calls
     * @param  string  $part
     * @return int
     */
    private function positionOf(array $calls, string $part): int
    {
        foreach ($calls as $position => $call) {
            if (str_contains($call, $part)) {
                return $position;
            }
        }

        $this->fail("No call holds {$part}: ".implode("\n", $calls));
    }

    /**
     * The files of a small extension, by their paths.
     *
     * @return array<string, string>
     */
    private function files(): array
    {
        return [
            'composer.json' => '{"name": "'.self::PACKAGE.'"}',
            'src/BoxLabelsDomain.php' => "<?php\n",
            'resources/icon.bin' => "\x00\x01\xff binary\n",
            'database/migrations/'.self::MIGRATION.'.php' => "<?php\n",
        ];
    }

    /**
     * Has the journal print these files as journal:extension-files does.
     *
     * @param  array<string, string>  $files
     * @param  string|null  $digest
     */
    private function journalHandsOver(array $files, string|null $digest = null): void
    {
        $lines = [
            "@package\t".self::PACKAGE,
            "@key\tbox-labels",
            "@domains\tDomain\\BoxLabels\\BoxLabelsDomain",
            "@commit\t".self::COMMIT,
            "@digest\t".($digest ?? ExtensionFiles::digestOf($files)),
        ];

        foreach ($files as $path => $contents) {
            $lines[] = "{$path}\t".base64_encode($contents);
        }

        $this->record(self::FILES_CALL, implode("\n", $lines)."\n");
    }

    /**
     * Has docker answer the call with the output, unless an earlier recording holds it.
     */
    private function record(string $call, string $output = '', int $exit = 0): void
    {
        $this->docker()->respondAs($this->recordingOf($call, $output, $exit), $call, $call);
    }

    /**
     * Has docker fail the call once, before any other answer to it.
     */
    private function failOnce(string $call): void
    {
        $this->docker()->respondOnceFrom($this->recordingOf($call, '', 1), $call);
    }

    /**
     * @param  string  $call
     * @param  string  $output
     * @param  int  $exit
     * @return string
     */
    private function recordingOf(string $call, string $output, int $exit): string
    {
        $path = $this->docker()->home.'/recording-'.$this->recordings++.'.json';

        file_put_contents($path, json_encode([[
            'arguments' => explode(' ', $call),
            'output' => $output,
            'error' => '',
            'exit' => $exit,
        ]], JSON_THROW_ON_ERROR));

        return $path;
    }

    /**
     * Installs the fixture release with install.sh, with the recordings an installation answers with.
     */
    private function installation(): void
    {
        $this->docker = RecordedDocker::fromFiles([
            $this->recording('installed'),
            $this->recording('rolling-release'),
            $this->recording('updated'),
        ]);

        $repository = new ReleaseRepository($this->docker->home);

        $repository
            ->addProjectFiles([
                '.env.example',
                'scripts/lib',
                'installer',
                'resources/terminal/lib/texts.sh',
                'resources/terminal/texts.tsv',
                'update.sh',
            ])
            ->addFixture('compose.yaml', 'compose.yaml')
            ->addFixture('services', 'services')
            ->write('extensions/.gitignore', "*\n!.gitignore\n")
            ->write('.docker/web/Caddyfile', ":54700\n");

        $repository->publish();

        $run = $this->docker->run(dirname(__DIR__, 2).'/install.sh', [
            'JOURNAL_REPOSITORY' => $repository->address(),
            'JOURNAL_BRANCH' => 'version-6',
            'JOURNAL_FOLDER' => $this->folder(),
            'APP_PORT' => (string) $this->freePort(),
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        foreach (['journal-fake-app', 'journal-fake-web'] as $image) {
            $this->record("image inspect --format {{.Id}} {$image}", "sha256:{$image}\n");
            $this->record("tag {$image} {$image}:previous");
            $this->record("tag {$image}:previous {$image}");
        }

        // Before the switch only the old app runs; after it the rolled-up one too.
        $this->docker()->respondOnceFrom($this->recording('updated'), 'compose ps -q app');
    }

    /**
     * Runs update.sh as the updater does for an install.
     *
     * @param  array<string, string>  $environment
     * @return ShellRun
     */
    private function change(array $environment = []): ShellRun
    {
        return $this->docker()->run($this->folder().'/update.sh', $environment + [
            'JOURNAL_EXTENSION_CHANGE' => 'install '.self::VERSION,
            'JOURNAL_EXTENSION_CHANGE_ID' => self::CHANGE,
            'JOURNAL_EXTENSION_BEAT' => '0.05',
        ]);
    }

    /**
     * @return void
     */
    private function assertNothingChanged(): void
    {
        $extensions = $this->folder().'/extensions';

        $this->assertSame(['.gitignore'], array_values(array_diff((array) scandir($extensions), ['.', '..'])));
        $this->assertDirectoryDoesNotExist($this->folder().'/.update/lock');
    }

    /**
     * What the script noted for the updater under the name.
     */
    private function assertTryDidNotRun(ShellRun $run, string $detail): void
    {
        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('try', $this->noted('reason'), $run->output.$run->errorOutput);
        $this->assertSame($detail, $this->noted('detail'));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertNothingChanged();
    }

    /**
     * @param  string  $name
     * @return string
     */
    private function noted(string $name): string
    {
        return trim((string) new Filesystem()->get($this->folder()."/.update/extension/{$name}"));
    }

    /**
     * @return RecordedDocker
     */
    private function docker(): RecordedDocker
    {
        return $this->docker ?? throw new \LogicException('The installation is not made.');
    }

    /**
     * @return string
     */
    private function folder(): string
    {
        return $this->docker()->home.'/journal';
    }

    /**
     * @param  string  $name
     * @return string
     */
    private function recording(string $name): string
    {
        return dirname(__DIR__)."/Recordings/Docker/$name.json";
    }

    /**
     * @return int
     */
    private function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr((string) stream_socket_get_name($socket, false), ':'), 1);

        fclose($socket);

        return $port;
    }
}
