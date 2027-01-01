<?php

declare(strict_types=1);

namespace Tests\Install;

use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ScreenWalk\ScreenReader;
use Tests\Support\Terminal\TerminalSession;

/**
 * How long a walk waits for a screen, with made-up scripts that never show one.
 */
#[TestSubject(ScreenReader::class)]
final class ScreenReaderTest extends EngineTestCase
{
    private const float PATIENCE_SECONDS = 0.5;

    /**
     * @param  string  $script  one that hangs silently, one that turns a spinner and one that counts
     */
    #[TestWith(['while :; do sleep 0.1; done'])]
    #[TestWith(['while :; do for frame in ⠋ ⠙; do printf "\r%s" "$frame"; sleep 0.1; done; done'])]
    #[TestWith(['count=0; while :; do count=$((count + 1)); printf "\r%s" "$count"; sleep 0.1; done'])]
    public function test_a_script_that_hangs_makes_the_walk_stuck(string $script): void
    {
        $reader = new ScreenReader($this->terminalOf($script), static fn (): null => null, patience: self::PATIENCE_SECONDS);

        $this->assertThrows($reader->next(...), RuntimeException::class);
    }

    public function test_a_script_that_goes_on_doing_new_things_is_waited_for(): void
    {
        $script = 'for step in a b c d e f; do echo "step $step"; sleep 0.2; done';
        $reader = new ScreenReader($this->terminalOf($script), static fn (): null => null, patience: self::PATIENCE_SECONDS);

        $this->assertNull($reader->next());
    }

    /**
     * The script running in a terminal, which closes with the test.
     */
    private function terminalOf(string $script): TerminalSession
    {
        $session = new TerminalSession('sh -c '.escapeshellarg($script), []);

        $this->beforeApplicationDestroyed($session->close(...));

        return $session;
    }
}
