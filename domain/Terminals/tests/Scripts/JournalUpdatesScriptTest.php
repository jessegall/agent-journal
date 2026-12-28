<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Files\TerminalBundle;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

/**
 * A terminal fetches the client files of its journal once for the whole machine, and takes nothing its user did not
 * allow, or that is not whole.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/journal-updates.sh')]
final class JournalUpdatesScriptTest extends EngineTestCase
{
    private const string ORIGIN = 'https://journal.example';

    private RecordedDocker $world;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->world = RecordedDocker::missing();

        $this->world->addExecutable('sha256sum', "#!/bin/sh\nexec /usr/bin/sha256sum \"\$@\"\n");

        $this->journalHas($this->app->make(TerminalBundle::class)->contents());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->world->stop();

        parent::tearDown();
    }

    #[TestWith(['chosen'])]
    #[TestWith(['together'])]
    public function test_the_files_of_the_journal_are_fetched_once_and_used(string $step): void
    {
        $this->assertSame('', $this->runStep($step));

        $digest = $this->digest();

        $this->assertCount(1, $this->calls());
        $this->assertSame("{$digest}\n", File::get("{$this->folder()}/current"));

        $this->assertFileEquals(
            base_path('domain/Terminals/resources/terminal/wait-for-work.sh'),
            "{$this->folder()}/{$digest}/wait-for-work.sh",
        );

        $this->assertSame("https://example.test/journal\n", File::get("{$this->folder()}/{$digest}/repository"));
        $this->assertSame([], File::glob("{$this->folder()}/{lock,failed,.fetched*}", GLOB_BRACE));
    }

    public function test_the_key_of_the_terminal_stands_on_no_command_line(): void
    {
        $this->runStep('chosen');

        $this->assertStringNotContainsString('a-key', implode("\n", $this->calls()));
    }

    #[TestWith(['not_chosen'])]
    #[TestWith(['taken_back'])]
    #[TestWith(['other_address'])]
    public function test_nothing_is_fetched_without_the_yes_for_this_address(string $step): void
    {
        $this->assertSame('', $this->runStep($step));

        $this->assertSame([], $this->calls());
    }

    public function test_files_fetched_before_the_yes_was_taken_back_are_not_placed(): void
    {
        $first = str_repeat('a', 64);
        $second = str_repeat('b', 64);

        $this->assertSame(
            "{$this->folder()}/{$first}\n{$this->folder()}/{$second}\n",
            $this->runStep('taken_back_after_fetch'),
        );
    }

    public function test_files_with_another_digest_are_not_used_and_asked_for_only_once(): void
    {
        $this->runStep('refused', ['DIGEST' => str_repeat('a', 64)]);

        $this->assertNothingUsed('damaged');
        $this->assertCount(1, $this->calls());
    }

    #[TestWith(['/outside'])]
    #[TestWith(["lib/a\nb"])]
    #[TestWith(['../outside'])]
    #[TestWith(['repository'])]
    #[TestWith(['lib/.hidden'])]
    public function test_a_file_with_an_unsafe_name_refuses_them_all(string $name): void
    {
        $this->journalHas([
            'launcher.sh' => 'true',
            $name => 'text',
        ]);

        $this->runStep('refused');

        $this->assertNothingUsed('damaged');
        $this->assertFileDoesNotExist("{$this->folder()}/../outside");
    }

    public function test_an_address_without_a_safe_connection_is_not_asked(): void
    {
        $this->runStep('refused', ['ORIGIN' => 'http://journal.example']);

        $this->assertSame([], $this->calls());
        $this->assertSame("unreached\n", File::get("{$this->world->home}/failure"));
    }

    public function test_a_journal_that_does_not_answer_leaves_the_terminal_as_it_is(): void
    {
        File::delete("{$this->world->home}/answer.json");

        $this->runStep('refused');

        $this->assertNothingUsed('unreached');
    }

    public function test_the_version_in_use_the_one_before_and_those_a_terminal_names_stay(): void
    {
        $this->runStep('older_ones');

        $left = array_map(basename(...), File::directories($this->folder()));

        sort($left);

        $this->assertSame([str_repeat('a', 64), str_repeat('b', 64), str_repeat('c', 64)], $left);
    }

    #[TestWith(['start.sh', 'run', "# why\nrun\n\n    # how"])]
    #[TestWith(['start.json', '{"a": 1, "b": 2}', "{\n  \"b\": 2,\n  \"a\": 1\n}"])]
    #[TestWith(['display.sh', 'run', 'walk'])]
    public function test_a_change_that_changes_nothing_at_the_start_asks_for_none(
        string $file,
        string $before,
        string $after,
    ): void {
        $this->assertSame('', $this->neededStart($file, $before, $after));
    }

    #[TestWith(['start.sh', 'run', 'walk'])]
    #[TestWith(['start.json', '{"timeout": 600}', '{"timeout": 3}'])]
    public function test_a_change_of_what_is_read_at_the_start_asks_for_one(
        string $file,
        string $before,
        string $after,
    ): void {
        $this->assertSame("asks for a start\n", $this->neededStart($file, $before, $after));
    }

    /**
     * What the step prints for two clients of which this file alone differs.
     */
    private function neededStart(string $file, string $before, string $after): string
    {
        return $this->runStep('needs_start', [
            'CHANGED' => $file,
            'BEFORE' => $before,
            'AFTER' => $after,
        ]);
    }

    /**
     * Has the journal answer with the files.
     *
     * @param  array<string, string>  $files
     */
    private function journalHas(array $files): void
    {
        File::put("{$this->world->home}/answer.json", (string) json_encode(['files' => $files]));
    }

    /**
     * Runs the step of the fixture and gives what it printed as an error.
     *
     * @param  string  $step
     * @param  array<string, string>  $environment
     * @return string
     */
    private function runStep(string $step, array $environment = []): string
    {
        $run = $this->world->run(base_path('tests/Fixtures/TerminalMenu/journal-updates.sh'), [
            'RELEASE' => base_path(),
            'STEP' => $step,
            'ORIGIN' => self::ORIGIN,
            'DIGEST' => $this->digest(),
            ...$environment,
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return $run->errorOutput;
    }

    /**
     * Asserts that the terminal goes on with what it had, and says why.
     */
    private function assertNothingUsed(string $failure): void
    {
        $this->assertSame("{$failure}\n", File::get("{$this->world->home}/failure"));
        $this->assertFileDoesNotExist("{$this->folder()}/current");
        $this->assertSame([], File::directories($this->folder()));
    }

    /**
     * The calls of curl, each with its arguments.
     *
     * @return list<string>
     */
    private function calls(): array
    {
        $file = "{$this->world->home}/curl-calls";

        return File::exists($file) ? File::lines($file)->filter()->values()->all() : [];
    }

    /**
     * The digest of the files the journal has.
     */
    private function digest(): string
    {
        return $this->app->make(TerminalBundle::class)->digest();
    }

    /**
     * The folder of the files of the journal on the machine.
     */
    private function folder(): string
    {
        return "{$this->world->home}/.local/share/journal/journals/https---journal-example";
    }
}
