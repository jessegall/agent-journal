<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use Closure;

/**
 * Makes the playing file of a run and what is noted of it, from the texts of the run's folder.
 */
final readonly class PlayRun
{
    private PlayWriter $writer;

    public function __construct(ScreenShell $still, PlayShell $shell, ScreenMode $mode = ScreenMode::Playing)
    {
        $this->writer = new PlayWriter($still, $shell, $mode);
    }

    /**
     * The playing file beside its length and digest, or the reason there is none.
     *
     * @param  Closure(string): string  $contentOf  the text of a file of the run by its name
     * @return ScreenPage
     */
    public function run(Closure $contentOf): ScreenPage
    {
        $started = hrtime(true);
        $job = json_decode($contentOf('screens.json'), true, flags: JSON_THROW_ON_ERROR);
        $files = [];

        try {
            $screens = [];

            foreach ($job['screens'] as $screen) {
                $screens[$screen['name']] = $contentOf($screen['file']);
            }

            $finished = $this->writer->write(new PlaySource(
                $screens,
                array_values(array_map($contentOf, $job['styles'])),
                array_map($contentOf, $job['parts']),
                array_map($contentOf, $job['fonts']),
                $job['quiet'] ?? 0,
            ));

            $files[] = $finished->html;

            $result = [
                'length' => strlen($finished->html),
                'digest' => hash('sha256', $finished->html),
            ];
        } catch (ScreenNotShown $refusal) {
            $result = ['reason' => $refusal->reason->value];
        }

        $result['tookMs'] = intdiv(hrtime(true) - $started, 1_000_000);

        return new ScreenPage($files, json_encode($result, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
