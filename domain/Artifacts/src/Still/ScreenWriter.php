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
    ) {
        $this->text = new ScreenText($shell);
        $this->parts = new PartFiller($this->text);
    }

    /**
     * The still file of the screen; refused with a reason when none can be made.
     */
    public function write(ScreenSource $source): FinishedScreen
    {
        if ($source->width > self::SIZE_LIMIT || $source->height > self::SIZE_LIMIT) {
            throw new ScreenNotShown(NotShownReason::PageTooLarge);
        }

        $leftOut = new LeftOut();
        $body = $this->text->body($source->html);

        $this->parts->fill($body, $source->parts, $leftOut);

        $first = new FirstValues();
        $styles = new StyleReader($leftOut, $source->fonts, first: $first);
        $quiet = new StyleReader(new LeftOut(), $source->fonts, first: $first);
        [$still, $sheets] = new ScreenFilter($styles, $leftOut)->filter($body);

        $this->drawn->check($still, $leftOut);

        $css = [];

        foreach ([...$source->styles, ...$sheets] as $at => $sheet) {
            $reader = $at < $source->quietStyles ? $quiet : $styles;

            $css[] = $reader->stylesheet($this->text->checked($sheet));
        }

        $html = $this->file($source, implode([...$styles->firstValues(), ...$css]), $still);

        if (strlen($html) > self::BYTE_LIMIT) {
            throw new ScreenNotShown(NotShownReason::FileTooLarge);
        }

        if ($this->readAgain($source, $html) !== $html) {
            throw new ScreenNotShown(NotShownReason::ReadsDifferently);
        }

        return new FinishedScreen($html, $leftOut->notes(), $leftOut->more());
    }

    /**
     * The file as it is written again after reading it with the same parser.
     */
    private function readAgain(ScreenSource $source, string $html): string
    {
        $document = $this->text->document($html);
        $style = $document->head?->querySelector('style');
        $leftOut = new LeftOut();
        $styles = new StyleReader($leftOut, $source->fonts, isFinished: true);
        [$still] = new ScreenFilter($styles, $leftOut)->filter($this->text->bodyOf($document));
        $css = [];

        if ($style instanceof Element) {
            $css[] = $styles->stylesheet((string) $style->textContent);
        }

        return $this->file($source, implode($css), $still);
    }

    /**
     * @param  ScreenSource  $source
     * @param  string  $css
     * @param  StillElement  $body
     * @return string
     */
    private function file(ScreenSource $source, string $css, StillElement $body): string
    {
        $width = (string) $source->width;

        if ($source->flows) {
            $width = ScreenShell::ANY_WIDTH;
        }

        return $this->shell->around($this->markup->inside($body), $width, $css);
    }
}
