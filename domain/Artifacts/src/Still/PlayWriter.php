<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * Makes the one playing file of all screens of a version: the same list as for a still screen, with their scripts.
 */
final readonly class PlayWriter
{
    private const int BYTE_LIMIT = 5 * 1024 * 1024;

    private ScreenWriter $writer;

    private ScreenText $text;

    public function __construct(ScreenShell $still, private PlayShell $shell, ScreenMode $mode = ScreenMode::Playing)
    {
        $this->writer = new ScreenWriter($still, mode: $mode);
        $this->text = new ScreenText($still);
    }

    /**
     * The playing file; refused with a reason when one of its screens cannot be written or it grows too large.
     */
    public function write(PlaySource $source): FinishedScreen
    {
        $leftOut = new LeftOut();
        $screens = [];
        $bytes = 0;

        foreach ($source->screens as $name => $html) {
            [$css, $body] = $this->writer->pieces(
                new ScreenSource($html, 0, parts: $source->parts, fonts: $source->fonts),
                $leftOut,
            );

            $screen = $this->shell->screen((string) $name, $css, $body);

            $screens[] = $screen;

            $bytes += strlen($screen);

            if ($bytes > self::BYTE_LIMIT) {
                throw new ScreenNotShown(NotShownReason::FileTooLarge);
            }
        }

        $file = $this->shell->around($this->shared($source, $leftOut), implode($screens));

        if (strlen($file) > self::BYTE_LIMIT) {
            throw new ScreenNotShown(NotShownReason::FileTooLarge);
        }

        return new FinishedScreen($file, $leftOut->notes(), $leftOut->more());
    }

    /**
     * The styles all screens share, written anew and read again.
     */
    private function shared(PlaySource $source, LeftOut $leftOut): string
    {
        $first = new FirstValues();
        $styles = new StyleReader($leftOut, $source->fonts, first: $first);
        $quiet = new StyleReader(new LeftOut(), $source->fonts, first: $first);
        $css = [];

        foreach ($source->styles as $at => $sheet) {
            $reader = $at < $source->quietStyles ? $quiet : $styles;

            $css[] = $reader->stylesheet($this->text->checked($sheet));
        }

        $shared = implode([...$styles->firstValues(), ...$css]);
        $again = new StyleReader(new LeftOut(), $source->fonts, isFinished: true)->stylesheet($shared);

        if ($again !== $shared) {
            throw new ScreenNotShown(NotShownReason::ReadsDifferently);
        }

        return $shared;
    }
}
