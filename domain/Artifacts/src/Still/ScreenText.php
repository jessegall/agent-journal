<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use Dom\Element;
use Dom\HTMLDocument;

/**
 * Takes the text of a file as UTF-8 and reads it as HTML.
 */
final readonly class ScreenText
{
    /**
     * The characters a text may not hold: every control character but tab and new line.
     */
    public const string CONTROLS = '/[\x00-\x08\x0B-\x1F\x7F]|\xC2[\x80-\x9F]/';

    public function __construct(private ScreenShell $shell) {}

    /**
     * The text with each line end as one new line; refused when it is not UTF-8 or holds control characters.
     */
    public function checked(string $text): string
    {
        $unmarked = $this->unmarked($text);
        $plain = str_replace("\r\n", "\n", $unmarked);

        if (preg_match('//u', $plain) !== 1) {
            throw new ScreenNotShown(NotShownReason::NotUtf8);
        }

        if (preg_match(self::CONTROLS, $plain) === 1) {
            throw new ScreenNotShown(NotShownReason::ControlCharacter);
        }

        return $plain;
    }

    /**
     * The body of a document that holds the checked text, read as UTF-8 whatever the text says.
     */
    public function body(string $text): Element
    {
        return $this->bodyOf($this->document($this->shell->around($this->checked($text))));
    }

    /**
     * The document of the text, read as UTF-8.
     */
    public function document(string $html): HTMLDocument
    {
        return HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
    }

    /**
     * The body of the document, or an empty one when what was read took its place.
     */
    public function bodyOf(HTMLDocument $document): Element
    {
        return $document->body ?? $document->createElement('body');
    }

    /**
     * The text without its byte order mark.
     */
    private function unmarked(string $text): string
    {
        if (! str_starts_with($text, "\u{FEFF}")) {
            return $text;
        }

        return substr($text, 3);
    }
}
