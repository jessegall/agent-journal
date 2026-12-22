<?php

declare(strict_types=1);

namespace Tests\Install;

use Override;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The installer's questions about the folder chosen, run for real in a shell against a docker that answers from a
 * recording; the choices made on the screens come from a list, the next one for each screen shown.
 */
#[ScriptTest('installer/lib/install-existing.sh')]
final class InstallChosenFolderTest extends EngineTestCase
{
    /**
     * The name the fixture's user types on the location screen after a refused one.
     */
    private const string SAMPLE_JOURNAL_NAME = 'Lab journal';

    /**
     * The down.
     */
    private const string DOWN = 'compose down --volumes --remove-orphans';

    /**
     * The call that lists the images Docker holds.
     */
    private const string IMAGE_LIST = 'image ls -q --no-trunc';

    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_an_absent_or_empty_folder_is_free_without_a_question(): void
    {
        $docker = $this->recordedDocker();

        mkdir("{$docker->home}/empty");

        $absent = $this->clear($docker, "{$docker->home}/absent", []);
        $empty = $this->clear($docker, "{$docker->home}/empty", []);

        $this->assertSame([0, 0], [$absent->exitCode, $empty->exitCode]);
        $this->assertSame([], $this->shownScreens($docker));
    }

    public function test_an_unfinished_install_goes_on_in_its_folder_with_what_it_wrote(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->unfinishedJournalIn($docker);

        $run = $this->clear($docker, $folder, ['resume']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['install-unfinished'], $this->shownScreens($docker));
        $this->assertFileExists("{$folder}/.env");
    }

    public function test_a_server_install_offers_the_server_address_and_keeps_where_it_runs(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'where', "{$docker->home}/agent-journal", ['server', 'address', 'offered']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['install-where', 'install-reach', 'install-location'], $this->shownScreens($docker));
        $this->assertStringContainsString('place="server"', $run->output);
        $this->assertStringNotContainsString('address="localhost', $run->output);
    }

    public function test_a_server_install_refuses_localhost_and_shows_the_location_screen_again(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'where', "{$docker->home}/agent-journal", [
            'server',
            'address',
            'server-localhost',
            'server-address',
        ]);

        $screens = ['install-where', 'install-reach', 'install-location', 'install-location'];

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame($screens, $this->shownScreens($docker));
        $this->assertNotSame('', $this->valuesOfScreen($docker, 4)['address_error']);
    }

    public function test_an_install_on_the_machine_itself_keeps_localhost(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'where', "{$docker->home}/agent-journal", ['machine', 'private', 'offered']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertStringContainsString('address="localhost:1"', $run->output);
        $this->assertStringContainsString('place="machine"', $run->output);
    }

    public function test_an_install_on_the_machine_shows_the_sharing_screen_and_keeps_the_folders_private_unless_chosen(): void
    {
        $docker = $this->recordedDocker();

        $private = $this->runChosen($docker, 'where', "{$docker->home}/agent-journal", [
            'machine',
            'private',
            'offered',
        ]);

        $privateScreens = $this->shownScreens($docker);

        $this->assertSame(0, $private->exitCode, $private->errorOutput);
        $this->assertSame(['install-where', 'install-sharing', 'install-location'], $privateScreens);
        $this->assertStringContainsString('bridge="off"', $private->output);

        $shared = $this->runChosen($this->recordedDocker(), 'where', "{$docker->home}/agent-journal", [
            'machine',
            'shared',
            'offered',
        ]);

        $this->assertStringContainsString('bridge="on"', $shared->output);
    }

    public function test_a_server_install_shows_no_sharing_screen_and_shares_nothing(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'where', "{$docker->home}/agent-journal", ['server', 'offered']);

        $this->assertNotContains('install-sharing', $this->shownScreens($docker));
        $this->assertStringContainsString('bridge="off"', $run->output);
    }

    public function test_the_location_screen_offers_a_name_and_refuses_one_the_settings_cannot_hold(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'where', "{$docker->home}/agent-journal", [
            'machine',
            'private',
            'bad-name',
            'named',
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $this->assertSame([
            'install-where',
            'install-sharing',
            'install-location',
            'install-location',
        ], $this->shownScreens($docker));

        $this->assertNotSame('', $this->valuesOfScreen($docker, 3)['name']);
        $this->assertNotSame('', $this->valuesOfScreen($docker, 4)['name_error']);
        $this->assertStringContainsString('name='.json_encode(self::SAMPLE_JOURNAL_NAME), $run->output);
    }

    public function test_starting_over_deletes_the_unfinished_install_with_its_images_and_build_cache_after_one_question(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->unfinishedJournalIn($docker);

        $run = $this->clear($docker, $folder, ['start_over', 'delete']);

        $imageRemovals = array_filter($docker->calls(), str_starts_with(?, 'image rm -f '));

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['install-unfinished', 'install-start-over'], $this->shownScreens($docker));
        $this->assertDirectoryDoesNotExist($folder);
        $this->assertContains(self::DOWN, $docker->calls());
        $this->assertCount(1, $imageRemovals);
        $this->assertStringEndsWith('-web', array_values($imageRemovals)[0]);
        $this->assertContains('builder prune -f', $docker->calls());
    }

    public function test_keeping_it_goes_back_to_the_unfinished_install_question(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->unfinishedJournalIn($docker);

        $run = $this->clear($docker, $folder, ['start_over', 'keep', 'resume']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $this->assertSame([
            'install-unfinished',
            'install-start-over',
            'install-unfinished',
        ], $this->shownScreens($docker));

        $this->assertFileExists("{$folder}/.env");
    }

    public function test_two_users_journals_in_folders_of_one_name_get_names_apart(): void
    {
        $docker = $this->recordedDocker();
        $folder = "{$docker->home}/agent-journal";

        $rootName = $this->nameAs($docker, $folder, '0', 'root');
        $userName = $this->nameAs($docker, $folder, '1001', 'tester');

        $this->assertSame('journal-agent-journal', $rootName);
        $this->assertSame('journal-tester-agent-journal', $userName);
    }

    public function test_a_stopped_install_takes_away_the_folder_it_made(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->unfinishedJournalIn($docker);

        $run = $this->runChosen($docker, 'stopped', $folder, []);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertDirectoryDoesNotExist($folder);
    }

    public function test_a_stopped_install_takes_away_the_parent_folders_it_made_and_keeps_the_others(): void
    {
        $docker = $this->recordedDocker();
        $made = "{$docker->home}/made";
        $folder = "{$made}/deeper/agent-journal";

        mkdir($folder, 0777, true);

        file_put_contents("{$folder}/compose.yaml", "services: {}\n");

        file_put_contents(
            "{$folder}/.env",
            "COMPOSE_PROJECT_NAME=agent-journal\nJOURNAL_REPOSITORY=https://github.com/jessegall/agent-journal\n",
        );

        $run = $docker->run(dirname(__DIR__).'/Fixtures/Install/chosen-questions.sh', [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'stopped',
            'CHOSEN_FOLDER' => $folder,
            'MADE_TOP' => $made,
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertDirectoryDoesNotExist($made);
        $this->assertDirectoryExists($docker->home);
    }

    public function test_the_images_there_before_an_install_are_kept_only_from_a_list_read_whole(): void
    {
        $recordings = dirname(__DIR__).'/Recordings/Docker';
        $docker = $this->recordedDocker();

        $docker->respondAs("{$recordings}/uninstall-alone.json", self::IMAGE_LIST, self::IMAGE_LIST);

        $docker->respondOnceFrom("{$recordings}/image-list-failed.json", self::IMAGE_LIST);

        $listed = $this->runChosen($docker, 'images-before', "{$docker->home}/absent", []);

        $this->assertStringStartsWith('sha256:', $listed->output);

        $this->docker?->stop();

        $failing = $this->recordedDocker();

        $failing->respondAs("{$recordings}/image-list-failed.json", self::IMAGE_LIST, self::IMAGE_LIST);

        $this->assertSame('', $this->runChosen($failing, 'images-before', "{$failing->home}/absent", [])->output);
    }

    public function test_a_stopped_install_leaves_a_finished_journal_where_it_is(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->unfinishedJournalIn($docker);

        file_put_contents("{$folder}/.installed-commit", str_repeat('a', 40)."\n");

        $run = $this->runChosen($docker, 'stopped', $folder, []);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileExists("{$folder}/.env");
    }

    public function test_an_unfinished_install_is_left_when_another_folder_is_chosen(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->unfinishedJournalIn($docker);

        $run = $this->clear($docker, $folder, ['another']);

        $this->assertSame(1, $run->exitCode);
        $this->assertSame(['install-unfinished'], $this->shownScreens($docker));
        $this->assertFileExists("{$folder}/.env");
    }

    public function test_a_folder_the_installer_did_not_make_is_left_alone(): void
    {
        $docker = $this->recordedDocker();
        $folder = "{$docker->home}/photos";

        mkdir($folder);

        file_put_contents("{$folder}/holiday.txt", 'mine');

        $run = $this->clear($docker, $folder, ['another']);

        $this->assertSame(1, $run->exitCode);
        $this->assertSame(['install-folder-in-use'], $this->shownScreens($docker));
        $this->assertFileExists("{$folder}/holiday.txt");
    }

    public function test_a_checkout_of_the_journal_is_never_offered_for_replacing(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->journalIn($docker);

        mkdir("{$folder}/.git");

        $run = $this->clear($docker, $folder, ['another']);

        $this->assertSame(1, $run->exitCode);
        $this->assertSame(['install-folder-in-use'], $this->shownScreens($docker));
    }

    public function test_a_confirmed_journal_stays_until_the_port_and_apparmor_steps_passed(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->journalIn($docker);

        $run = $this->clear($docker, $folder, ['replace', 'replace']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertNotContains(self::DOWN, $docker->calls());
        $this->assertDirectoryExists($folder);
    }

    public function test_a_journal_is_set_aside_only_after_it_was_looked_at_and_confirmed(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->journalIn($docker);

        $run = $this->runChosen($docker, 'replace', $folder, ['replace', 'keep', 'replace', 'replace']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $this->assertSame([
            'install-existing',
            'install-replace',
            'install-existing',
            'install-replace',
        ], $this->shownScreens($docker));

        $this->assertContains('compose down --remove-orphans', $docker->calls());
        $this->assertNotContains(self::DOWN, $docker->calls());
        $this->assertDirectoryDoesNotExist($folder);
        $this->assertFileExists("{$folder}.replaced/.env");
    }

    public function test_work_of_agents_is_named_and_needs_a_second_confirmation(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->journalIn($docker);

        mkdir("{$folder}/projects/atlas", recursive: true);
        mkdir("{$folder}/projects/shop");

        $run = $this->clear($docker, $folder, ['replace', 'replace', 'keep', 'another']);

        $this->assertSame(1, $run->exitCode);

        $this->assertSame([
            'install-existing',
            'install-replace',
            'install-review',
            'install-existing',
        ], $this->shownScreens($docker));

        $this->assertMatchesRegularExpression('/atlas.*shop/', $this->valuesOfScreen($docker, 3)['existing_work']);
        $this->assertNotContains(self::DOWN, $docker->calls());
        $this->assertDirectoryExists("{$folder}/projects/atlas");
    }

    public function test_a_journal_that_changed_since_it_was_looked_at_is_kept_and_shown_again(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->journalIn($docker);

        $run = $this->clear($docker, $folder, ['replace', 'change-and-replace', 'another']);

        $this->assertSame(1, $run->exitCode);
        $this->assertSame(['install-existing', 'install-replace', 'install-existing'], $this->shownScreens($docker));
        $this->assertSame('', $this->valuesOfScreen($docker, 1)['existing_notice']);
        $this->assertNotSame('', $this->valuesOfScreen($docker, 3)['existing_notice']);
        $this->assertNotContains(self::DOWN, $docker->calls());
        $this->assertDirectoryExists($folder);
    }

    public function test_esc_goes_back_to_the_folder_question_with_the_journal_untouched(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->journalIn($docker);

        $run = $this->clear($docker, $folder, ['esc']);

        $this->assertSame(1, $run->exitCode);
        $this->assertDirectoryExists($folder);
    }

    public function test_the_folder_question_repeats_until_a_free_folder_is_chosen(): void
    {
        $docker = $this->recordedDocker();
        $folder = $this->journalIn($docker);

        $run = $this->runChosen($docker, 'choose', $folder, ['place', 'another', 'place-elsewhere']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame("{$docker->home}/elsewhere", trim($run->output));
    }

    /**
     * Clears the folder for a new journal, with the choices given to the screens in turn.
     *
     * @param  RecordedDocker  $docker
     * @param  string  $folder
     * @param  list<string>  $choices
     * @return ShellRun
     */
    private function clear(RecordedDocker $docker, string $folder, array $choices): ShellRun
    {
        return $this->runChosen($docker, 'clear', $folder, $choices);
    }

    /**
     * Runs a step of the installer's questions in the world, with the choices given to the screens in turn.
     *
     * @param  RecordedDocker  $docker
     * @param  string  $step
     * @param  string  $folder
     * @param  list<string>  $choices
     * @param  array<string, string>  $environment
     * @return ShellRun
     */
    private function runChosen(
        RecordedDocker $docker,
        string $step,
        string $folder,
        array $choices,
        array $environment = [],
    ): ShellRun {
        $choiceLines = implode("\n", $choices)."\n";

        file_put_contents("{$docker->home}/choices", $choiceLines);

        return $docker->run(dirname(__DIR__).'/Fixtures/Install/chosen-questions.sh', [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => $step,
            'CHOSEN_FOLDER' => $folder,
            ...$environment,
        ]);
    }

    public function test_the_progress_details_open_at_first_show_lines_without_a_press_and_one_press_hides_them(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'details', "{$docker->home}/absent", []);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame("open\nstep one says hello\nhidden\n", $run->output);
    }

    public function test_an_address_on_another_host_shows_the_location_screen_again_with_its_error(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'choose', "{$docker->home}/absent", ['place-other-host', 'place']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['install-location', 'install-location'], $this->shownScreens($docker));
        $this->assertNotSame('', $this->valuesOfScreen($docker, 2)['address_error']);
        $this->assertSame('example.com:1', $this->valuesOfScreen($docker, 2)['address']);
    }

    public function test_a_domain_that_points_elsewhere_says_where_and_goes_on_when_chosen_anyway(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'where', "{$docker->home}/absent", [
            'server',
            'proxy',
            'domain-address',
            'anyway',
            'offered',
        ], ['DOMAIN_POINTS' => 'elsewhere']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame('install-domain-check', $this->shownScreens($docker)[3] ?? '');
        $this->assertStringContainsString('203.0.113.9', $this->valuesOfScreen($docker, 4)['domain_check']);
        $this->assertStringContainsString('journal.example.com', $this->valuesOfScreen($docker, 4)['domain_record']);
    }

    public function test_the_location_screen_notes_where_to_point_the_proxy_after_a_domain_behind_one(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'where', "{$docker->home}/absent", [
            'server',
            'proxy',
            'domain-address',
            'offered',
        ]);

        $note = $this->valuesOfScreen($docker, 4)['reach_note'];

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame('install-location', $this->shownScreens($docker)[3]);
        $this->assertCount(1, $note);
        $this->assertStringContainsString('journal.example.com', $note[0]);
        $this->assertStringContainsString('{field.address}', $note[0]);
    }

    public function test_the_location_screen_has_no_note_for_the_server_s_own_address(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'where', "{$docker->home}/absent", ['server', 'address', 'offered']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame([], $this->valuesOfScreen($docker, 3)['reach_note']);
    }

    public function test_a_whole_address_typed_as_the_domain_is_kept_as_its_host(): void
    {
        $docker = $this->recordedDocker();

        $run = $this->runChosen($docker, 'reach', "{$docker->home}/absent", ['server', 'proxy', 'domain-address']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['install-where', 'install-reach', 'install-domain'], $this->shownScreens($docker));
        $this->assertSame("journal.example.com\n", $run->output);
    }

    /**
     * A folder the installer put a journal in.
     */
    private function journalIn(RecordedDocker $docker): string
    {
        $folder = "{$docker->home}/journal";

        mkdir($folder);

        file_put_contents("{$folder}/compose.yaml", "services: {}\n");
        file_put_contents("{$folder}/.env", "COMPOSE_PROJECT_NAME=journal-journal\n");
        file_put_contents("{$folder}/.installed-commit", str_repeat('a', 40)."\n");

        return $folder;
    }

    /**
     * A folder the installer made whose install did not finish: its settings are written, its commit is not.
     */
    private function unfinishedJournalIn(RecordedDocker $docker): string
    {
        $folder = "{$docker->home}/agent-journal";

        mkdir($folder);

        file_put_contents("{$folder}/compose.yaml", "services: {}\n");

        file_put_contents(
            "{$folder}/.env",
            "COMPOSE_PROJECT_NAME=agent-journal\nJOURNAL_REPOSITORY=https://github.com/jessegall/agent-journal\n",
        );

        return $folder;
    }

    /**
     * The screens shown, in order.
     *
     * @param  RecordedDocker  $docker
     * @return list<string>
     */
    private function shownScreens(RecordedDocker $docker): array
    {
        $file = "{$docker->home}/shown";

        if (! is_file($file)) {
            return [];
        }

        return file($file, FILE_IGNORE_NEW_LINES);
    }

    /**
     * The values the screen of that number was filled with, counted from the first one shown.
     *
     * @param  RecordedDocker  $docker
     * @param  int  $number
     * @return array<string, string>
     */
    private function valuesOfScreen(RecordedDocker $docker, int $number): array
    {
        $json = (string) file_get_contents("{$docker->home}/values-{$number}");

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * A world whose docker answers as it does beside an installation.
     */
    private function recordedDocker(): RecordedDocker
    {
        $recordings = dirname(__DIR__).'/Recordings/Docker';

        $this->docker = RecordedDocker::fromFiles([
            "{$recordings}/docker-identity.json",
            "{$recordings}/installed.json",
        ]);

        return $this->docker;
    }

    /**
     * The Compose name a journal in the folder gets when the user of that id and name installs it.
     */
    private function nameAs(RecordedDocker $docker, string $folder, string $userId, string $userName): string
    {
        $run = $docker->run(dirname(__DIR__).'/Fixtures/Install/chosen-questions.sh', [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'name',
            'CHOSEN_FOLDER' => $folder,
            'USER_ID' => $userId,
            'USER_NAME' => $userName,
        ]);

        return trim($run->output);
    }
}
