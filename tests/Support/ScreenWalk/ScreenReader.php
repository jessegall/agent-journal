<?php

declare(strict_types=1);

namespace Tests\Support\ScreenWalk;

use Closure;
use RuntimeException;
use Tests\Support\Terminal\TerminalSession;

/**
 * Reads the screens a script shows in its terminal, one after another, each once it is drawn.
 */
final class ScreenReader
{
    /**
     * What the menu library writes each time it starts showing a screen: it turns bracketed paste on.
     */
    private const string SCREEN_START = "\e[?2004h";

    /**
     * What the menu library writes for each row it draws: it clears the row first.
     */
    private const string LINE_CLEAR = "\e[2K";

    /**
     * How long a screen's text stays the same before the user reads it as drawn.
     */
    private const float SETTLED_SECONDS = 0.4;

    /**
     * How long the user waits for the next screen, or for the script to end, before calling the walk stuck.
     */
    public const float PATIENCE_SECONDS = 5.0;

    /**
     * The poll microseconds.
     */
    private const int POLL_MICROSECONDS = 50_000;

    private int $screensStarted = 0;

    private string|null $lastScreen = null;

    /**
     * @param  TerminalSession  $session
     * @param  Closure(string): (WalkedScreen|null)  $screens  the screen whose texts the terminal shows; none when no screen fits
     * @param  Closure(): void|null  $meanwhile  what happens on the machine each time the user looks
     */
    public function __construct(
        private readonly TerminalSession $session,
        private readonly Closure $screens,
        private readonly Closure|null $meanwhile = null,
    ) {}

    /**
     * The next screen the script shows once it is drawn: another screen than the last, or the same one started again;
     * none when the script ended first.
     */
    public function next(): WalkedScreen|null
    {
        $deadline = microtime(true) + self::PATIENCE_SECONDS;
        $shown = null;
        $changedAt = microtime(true);
        $known = null;

        while (microtime(true) < $deadline) {
            if ($this->meanwhile !== null) {
                ($this->meanwhile)();
            }

            if ($this->session->hasEnded()) {
                return null;
            }

            $text = $this->session->screen()->text();
            $transcript = $this->session->transcript();
            $started = substr_count($transcript, self::SCREEN_START);
            $lastStart = strrpos($transcript, self::SCREEN_START);
            $isDrawing = $lastStart !== false && str_contains(substr($transcript, $lastStart), self::LINE_CLEAR);

            if ($text !== $shown) {
                $shown = $text;
                $changedAt = microtime(true);
            }

            $shownScreen = $isDrawing ? ($this->screens)($text) : null;
            $isNewScreen = $started > $this->screensStarted || $shownScreen?->key !== $this->lastScreen;
            $screen = $isNewScreen ? $shownScreen : null;
            $isSettled = microtime(true) - $changedAt >= self::SETTLED_SECONDS;
            $isSeenTwice = $screen !== null && $screen === $known;
            $isDrawn = $screen !== null && ($isSettled || ($screen->waitsForWork && $isSeenTwice));

            if ($isDrawn) {
                $this->screensStarted = $started;
                $this->lastScreen = $screen->key;

                return $screen;
            }

            $known = $screen;

            usleep(self::POLL_MICROSECONDS);
        }

        throw new RuntimeException("No known screen showed and the script did not end:\n{$shown}");
    }

    /**
     * What a program wrote to the terminal without its codes for colours, the cursor and the screen, each code that
     * moves to another row read as a line end.
     */
    public static function withoutEscapeCodes(string $written): string
    {
        $linesApart = (string) preg_replace('/\e\[\d+;\d+H/', "\n", $written);

        return (string) preg_replace('/\e\[[0-9;?]*[A-Za-z~]|\e\][^\a]*\a|\e[()][A-Z0-9]|\e[=>78]/', '', $linesApart);
    }
}
