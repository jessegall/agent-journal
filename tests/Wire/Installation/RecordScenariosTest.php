<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockCheckout;
use Tests\TestCase;

/**
 * scripts/record-scenarios.sh run for real in a checkout whose Docker is a mock: the own terminal of a play is lent
 * the held account's sign-in only while the play runs, a failed play's kept scratch folder keeps none of it, and the
 * play is given each of the machine's own values whole.
 */
#[OverTheWire]
final class RecordScenariosTest extends TestCase
{
    private const string OWNER = 'owner@journal.test';

    private const string SCENARIO = 'claude-code/terminal-turn';

    private const string HELD_CREDENTIALS = "{\"claudeAiOauth\": {\"accessToken\": \"fake-access-token\"}}\n";

    private const string HELD_SETTINGS = "{\"hasCompletedOnboarding\": true}\n";

    private MockCheckout $checkout;

    protected function setUp(): void
    {
        parent::setUp();

        $this->checkout = MockCheckout::withRecordingScript();
        $this->checkout->docker->holdAccountFile('.credentials.json', self::HELD_CREDENTIALS);
        $this->checkout->docker->holdAccountFile('.claude.json', self::HELD_SETTINGS);
    }

    protected function tearDown(): void
    {
        $this->checkout->remove();

        parent::tearDown();
    }

    public function test_the_play_is_lent_the_held_sign_in_and_the_scratch_folder_goes_with_it_after_the_play(): void
    {
        $run = $this->checkout->runRecording('--owner='.self::OWNER, self::SCENARIO);

        $this->assertTrue($run->isSuccessful(), $run->getErrorOutput());
        $this->assertSame(self::HELD_CREDENTIALS, $this->checkout->docker->fileLentToPlay('.credentials.json'));
        $this->assertSame(self::HELD_SETTINGS, $this->checkout->docker->fileLentToPlay('.claude.json'));
        $this->assertFalse(File::exists($this->checkout->docker->playScratchFolder()));
    }

    public function test_a_failed_play_keeps_its_scratch_folder_without_the_sign_in_it_was_lent(): void
    {
        $this->checkout->docker->failPlays();

        $run = $this->checkout->runRecording('--owner='.self::OWNER, self::SCENARIO);

        $scratch = $this->checkout->docker->playScratchFolder();
        $this->assertSame(1, $run->getExitCode());
        $this->assertSame(self::HELD_CREDENTIALS, $this->checkout->docker->fileLentToPlay('.credentials.json'));
        $this->assertTrue(File::isDirectory("{$scratch}/state/01mockbinding"));
        $this->assertSame([], File::glob("{$scratch}/state/*/kept"));
    }

    public function test_the_play_is_given_each_machine_value_whole_a_name_with_a_space_staying_one_value(): void
    {
        $machineValues = array_filter([
            $this->checkout->recordingHome(),
            $this->checkout->recordingTemporaryFolder(),
            trim(new Process(['id', '-un'])->mustRun()->getOutput()),
            $this->fullName(),
        ]);

        $this->checkout->runRecording('--owner='.self::OWNER, self::SCENARIO);

        $arguments = $this->checkout->docker->playArguments();
        $scratchEnd = '/'.basename($this->checkout->recordingTemporaryFolder()).'/'
            .basename($this->checkout->docker->playScratchFolder());
        $this->assertContains('--owner='.self::OWNER, $arguments);

        foreach ($machineValues as $machineValue) {
            $this->assertContains("--machine-value={$machineValue}", $arguments);
        }

        // The scratch folder goes as it was made and as its real path, which is the same folder.
        $this->assertCount(2, array_filter(
            $arguments,
            fn (string $argument): bool => str_starts_with($argument, '--machine-value=')
                && str_ends_with($argument, $scratchEnd),
        ));
    }

    /**
     * The full name of the user the test runs as, or nothing on a machine whose id names none.
     */
    private function fullName(): string
    {
        $fullName = new Process(['id', '-F']);
        $fullName->run();

        return trim($fullName->getOutput());
    }
}
