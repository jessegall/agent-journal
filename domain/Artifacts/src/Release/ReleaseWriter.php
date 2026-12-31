<?php

declare(strict_types=1);

namespace Domain\Artifacts\Release;

use Domain\Artifacts\Still\LeftOut;
use Domain\Artifacts\Still\MarkupWriter;
use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\Still\ScreenFilter;
use Domain\Artifacts\Still\ScreenNotShown;
use Domain\Artifacts\Still\ScreenShell;
use Domain\Artifacts\Still\ScreenText;
use Domain\Artifacts\Still\StyleReader;

/**
 * Makes the public file of a finished screen: a new file of what may leave, which reads back as itself.
 */
final readonly class ReleaseWriter
{
    private const int BYTE_LIMIT = 5 * 1024 * 1024;

    private const string FONT = '/data:font\/woff2;base64,([A-Za-z0-9+\/]*={0,2})/';

    private const string FONT_START = 'wOF2';

    private ScreenText $text;

    public function __construct(private ScreenShell $shell, private MarkupWriter $markup = new MarkupWriter())
    {
        $this->text = new ScreenText($shell);
    }

    /**
     * The public file of the finished screen at the width; refused with a reason when none can be made for certain.
     */
    public function write(string $finished, int $width): ReleaseFile
    {
        $file = $this->made($finished, $width);

        if (strlen($file->html) > self::BYTE_LIMIT) {
            throw new ScreenNotShown(NotShownReason::FileTooLarge);
        }

        if (! $this->made($file->html, $width)->hasSameHtml($file)) {
            throw new ScreenNotShown(NotShownReason::ReadsDifferently);
        }

        return $file;
    }

    /**
     * The public file of what the source holds.
     */
    private function made(string $source, int $width): ReleaseFile
    {
        $document = $this->text->document($this->text->checked($source));
        $style = $document->head?->querySelector('style:not([media])');
        $sheet = (string) $style?->textContent;
        $styles = new StyleReader(new LeftOut(), $this->fontsIn($sheet), isFinished: true);
        [$still] = new ScreenFilter($styles, new LeftOut())->filter($this->text->bodyOf($document));

        $named = new Named();
        $css = new ReleaseCss($named);
        $written = $css->stylesheet($styles->stylesheet($sheet));
        $bodies = new ReleaseBody($css, $named);
        $body = $bodies->of($still);

        $bodies->trim($body);

        $html = $this->shell->around($this->markup->inside($body), (string) $width, $written);

        return new ReleaseFile($html, new ReleaseWords($css)->of($body, $written));
    }

    /**
     * The bytes of each font the stylesheet holds that is a WOFF2 written in the one way there is.
     *
     * @param  string  $sheet
     * @return array<string, string>
     */
    private function fontsIn(string $sheet): array
    {
        preg_match_all(self::FONT, $sheet, $found);

        $fonts = [];

        foreach ($found[1] as $at => $encoded) {
            $bytes = (string) base64_decode($encoded, true);

            if (str_starts_with($bytes, self::FONT_START) && base64_encode($bytes) === $encoded) {
                $fonts["font{$at}"] = $bytes;
            }
        }

        return $fonts;
    }
}
