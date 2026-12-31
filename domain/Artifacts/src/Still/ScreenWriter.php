<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use Dom\Element;

/**
 * Makes the one still file of a screen: a new file of what may stay, never the old one changed.
 */
final readonly class ScreenWriter
{
    private const int SIZE_LIMIT = 20_000;

    private const int BYTE_LIMIT = 5 * 1024 * 1024;

    private ScreenText $text;

    private PartFiller $parts;

    public function __construct(
        private ScreenShell $shell,
        private DrawnCount $drawn = new DrawnCount(),
        private MarkupWriter $markup = new MarkupWriter(),
        private ScreenMode $mode = ScreenMode::Still,
    ) {
        $this->text = new ScreenText($shell);
        $this->parts = new PartFiller($this->text);
    }

    /**
     * The still file of the screen; refused with a reason when none can be made.
     */
    public function write(ScreenSource $source): FinishedScreen
    {
        $leftOut = new LeftOut();
        [$css, $markup] = $this->pieces($source, $leftOut);

        return new FinishedScreen($this->file($source, $css, $markup), $leftOut->notes(), $leftOut->more());
    }

    /**
     * The styles and the body of the screen as they stand in its file, which was read again and found the same.
     *
     * @param  ScreenSource  $source
     * @param  LeftOut  $leftOut  gets what is left out of the screen
     * @return array{string, string}
     */
    public function pieces(ScreenSource $source, LeftOut $leftOut): array
    {
        if ($source->width > self::SIZE_LIMIT || $source->height > self::SIZE_LIMIT) {
            throw new ScreenNotShown(NotShownReason::PageTooLarge);
        }

        $body = $this->text->body($source->html);

        $this->parts->fill($body, $source->parts, $leftOut);

        $first = new FirstValues();
        $styles = new StyleReader($leftOut, $source->fonts, first: $first);
        $quiet = new StyleReader(new LeftOut(), $source->fonts, first: $first);
        [$still, $sheets] = new ScreenFilter($styles, $leftOut, $this->mode)->filter($body);

        $this->drawn->check($still, $leftOut);

        $css = [];

        foreach ([...$source->styles, ...$sheets] as $at => $sheet) {
            $reader = $at < $source->quietStyles ? $quiet : $styles;

            $css[] = $reader->stylesheet($this->text->checked($sheet));
        }

        $sheet = implode([...$styles->firstValues(), ...$css]);
        $markup = $this->markup->inside($still);
        $html = $this->file($source, $sheet, $markup);

        if (strlen($html) > self::BYTE_LIMIT) {
            throw new ScreenNotShown(NotShownReason::FileTooLarge);
        }

        if ($this->readAgain($source, $html) !== $html) {
            throw new ScreenNotShown(NotShownReason::ReadsDifferently);
        }

        return [$sheet, $markup];
    }

    /**
     * The file as it is written again after reading it with the same parser.
     */
    private function readAgain(ScreenSource $source, string $html): string
    {
        $document = $this->text->document($html);
        $style = $document->head?->querySelector('style:not([media])');
        $leftOut = new LeftOut();
        $styles = new StyleReader($leftOut, $source->fonts, isFinished: true);
        [$still] = new ScreenFilter($styles, $leftOut, $this->mode)->filter($this->text->bodyOf($document));
        $css = [];

        if ($style instanceof Element) {
            $css[] = $styles->stylesheet((string) $style->textContent);
        }

        return $this->file($source, implode($css), $this->markup->inside($still));
    }

    /**
     * The file of the screen, its body inside the shell.
     *
     * @param  ScreenSource  $source
     * @param  string  $css
     * @param  string  $body
     * @return string
     */
    private function file(ScreenSource $source, string $css, string $body): string
    {
        $width = (string) $source->width;

        if ($source->flows) {
            $width = ScreenShell::ANY_WIDTH;
        }

        return $this->shell->around($body, $width, $css);
    }
}
