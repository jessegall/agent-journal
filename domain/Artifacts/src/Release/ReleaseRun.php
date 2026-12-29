<?php

declare(strict_types=1);

namespace Domain\Artifacts\Release;

use Closure;
use Domain\Artifacts\Still\ScreenNotShown;
use Domain\Artifacts\Still\ScreenPage;
use Domain\Artifacts\Still\ScreenShell;

/**
 * Makes one public file of a run: the file, its words and its length and digest, from the finished screens of the run's
 * folder.
 */
final readonly class ReleaseRun
{
    private ReleaseWriter $writer;

    public function __construct(ScreenShell $shell)
    {
        $this->writer = new ReleaseWriter($shell);
    }

    /**
     * The file of the number in screens.json, counted from 1, and its words; or the reason there is none.
     *
     * @param  Closure(string): string  $contentOf  the text of a file of the run by its name
     * @param  int  $number
     * @return ScreenPage
     */
    public function run(Closure $contentOf, int $number): ScreenPage
    {
        $job = json_decode($contentOf('screens.json'), true, flags: JSON_THROW_ON_ERROR);
        $screen = $job['screens'][$number - 1];
        $files = [];

        try {
            $file = $this->writer->write($contentOf($screen['file']), $screen['width']);
            $words = json_encode($file->words, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);

            $files = [$file->html, $words];

            $result = [
                'length' => strlen($file->html),
                'digest' => hash('sha256', $file->html),
            ];
        } catch (ScreenNotShown $refusal) {
            $result = ['reason' => $refusal->reason->value];
        }

        return new ScreenPage($files, json_encode($result, JSON_THROW_ON_ERROR));
    }
}
