<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Still;

use Domain\Artifacts\Still\FinishedScreen;
use Domain\Artifacts\Still\LeftOutNote;
use Domain\Artifacts\Still\ScreenShell;
use Domain\Artifacts\Still\ScreenSource;
use Domain\Artifacts\Still\ScreenWriter;
use Illuminate\Support\Facades\File;

/**
 * Writes a laptop screen and says what its whole file holds.
 */
trait WritesScreens
{
    /**
     * @param  string  $html
     * @param  list<string>  $styles
     * @param  array<string, string>  $parts
     * @param  array<string, string>  $fonts
     * @return FinishedScreen
     */
    private function written(string $html, array $styles = [], array $parts = [], array $fonts = []): FinishedScreen
    {
        return new ScreenWriter($this->shell())->write(new ScreenSource(
            $html,
            1280,
            800,
            $styles,
            $parts,
            $fonts,
        ));
    }

    /**
     * Each part a screen left out, as its reason and names.
     *
     * @param  FinishedScreen  $screen
     * @return list<list<string>>
     */
    private function leftOut(FinishedScreen $screen): array
    {
        return array_map(
            static fn (LeftOutNote $note): array => [$note->reason->value, ...$note->names],
            $screen->leftOut,
        );
    }

    /**
     * @param  string  $body
     * @param  string  $css
     * @return string
     */
    private function file(string $body, string $css = ''): string
    {
        return $this->shell()->around($body, '1280', $css);
    }

    private function shell(): ScreenShell
    {
        return new ScreenShell(File::get(__DIR__.'/../../resources/still/shell.html'));
    }
}
