<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use Closure;

/**
 * Makes one screen of a run: its file and what is noted of it, from the texts of the run's folder.
 */
final readonly class ScreenRun
{
    private ScreenWriter $writer;

    public function __construct(ScreenShell $shell)
    {
        $this->writer = new ScreenWriter($shell);
    }

    /**
     * The screen of the number in screens.json, counted from 1: the file beside its length and digest, or the reason it
     * is not shown.
     *
     * @param  Closure(string): string  $contentOf  the text of a file of the run by its name
     * @param  int  $number
     * @return ScreenPage
     */
    public function run(Closure $contentOf, int $number): ScreenPage
    {
        $started = hrtime(true);
        $job = json_decode($contentOf('screens.json'), true, flags: JSON_THROW_ON_ERROR);
        $screen = $job['screens'][$number - 1];
        $files = [];

        try {
            $finished = $this->writer->write(new ScreenSource(
                $contentOf($screen['file']),
                $screen['width'],
                $screen['height'],
                array_values(array_map($contentOf, $job['styles'])),
                array_map($contentOf, $job['parts']),
                array_map($contentOf, $job['fonts']),
                $screen['flows'],
                $job['quiet'] ?? 0,
            ));

            $files[] = $finished->html;

            $result = $this->resultOf($finished, $this->millisecondsSince($started));
        } catch (ScreenNotShown $refusal) {
            $result = new ScreenNotShownResult(
                $refusal->reason->value,
                $this->millisecondsSince($started),
                $refusal->circle,
            );
        }

        return new ScreenPage($files, json_encode($result, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /**
     * @param  FinishedScreen  $finished
     * @param  int  $tookMs
     * @return ScreenResult
     */
    private function resultOf(FinishedScreen $finished, int $tookMs): ScreenResult
    {
        return new ScreenResult(
            strlen($finished->html),
            hash('sha256', $finished->html),
            $finished->leftOut,
            $finished->more,
            $tookMs,
        );
    }

    /**
     * The whole milliseconds since a moment of the high resolution clock.
     */
    private function millisecondsSince(int $started): int
    {
        return intdiv(hrtime(true) - $started, 1_000_000);
    }
}
