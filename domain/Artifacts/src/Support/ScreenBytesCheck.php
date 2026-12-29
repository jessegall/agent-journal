<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Still\ScreenList;
use Domain\Artifacts\Still\ScreenShell;
use Illuminate\Filesystem\Filesystem;

/**
 * Goes over the bytes a container gave back once, without a parser, so a file it should not have written is not kept.
 */
final readonly class ScreenBytesCheck
{
    private const string OPENING = '/\G<([A-Za-z0-9]+)((?: [A-Za-z0-9_:-]+="[^"<]*")*+)>/';

    private const string CLOSING = '/\G<\/([A-Za-z0-9]+)>/';

    private const string ATTRIBUTE = '/ ([A-Za-z0-9_:-]+)="([^"<]*)"/';

    private const string SHELL = __DIR__.'/../../resources/still/shell.html';

    /**
     * A string of CSS, in which nothing loads.
     */
    private const string CSS_STRING = '/"(?:[^"\\\\\n]|\\\\.)*+"/';

    /**
     * What CSS outside a string may never hold: a tag, a function that takes an address, a comment with words, a quote
     * of its own or an escape that stands for a letter.
     */
    private const string CSS_FORBIDDEN = '/<(?! )|@import|(?:image-set|image|src|cross-fade|element)\(|\/\*(?!\*\/)|(?<!\\\\)\''
        .'|\\\\(?:[g-zG-Z]|0{0,4}(?:4[1-9a-fA-F]|5[0-9aA]|6[1-9a-fA-F]|7[0-9aA])(?![0-9a-fA-F]))'
        .'|url\((?!#[^)\s"\'\\\\]*\)|data:font\/woff2;base64,[A-Za-z0-9+\/=]*\))/i';

    public function __construct(private Filesystem $files) {}

    /**
     * Whether the file holds the fixed lines, only tags and attributes of the list, and no address.
     */
    public function passes(string $file): bool
    {
        if (preg_match('//u', $file) !== 1) {
            return false;
        }

        $shell = new ScreenShell($this->files->get(self::SHELL));
        $marked = $shell->around("\x02", "\x01", "\x03");

        $pattern = strtr(preg_quote($marked, '/'), [
            "\x01" => '(?:\d{1,5}|device-width)',
            "\x03" => '((?:(?!<\/style>).)*+)',
            "\x02" => '(.*)',
        ]);

        if (preg_match('/\A'.$pattern.'\z/s', $file, $found) !== 1) {
            return false;
        }

        return $this->isStyle($found[1]) && $this->isBody($found[2]);
    }

    /**
     * @param  string  $css
     * @return bool
     */
    private function isStyle(string $css): bool
    {
        $bare = preg_replace(self::CSS_STRING, '""', $css);

        return is_string($bare) && preg_match(self::CSS_FORBIDDEN, $bare) === 0 && preg_match('/<(?! )/', $css) === 0;
    }

    /**
     * @param  string  $body
     * @return bool
     */
    private function isBody(string $body): bool
    {
        $names = [...ScreenList::HTML_ELEMENTS, ...ScreenList::SVG_ELEMENTS];
        $length = strlen($body);
        $at = 0;

        while ($at < $length) {
            $at += strcspn($body, '<', $at);

            if ($at >= $length) {
                return true;
            }

            if (preg_match(self::CLOSING, $body, $found, 0, $at) === 1) {
                if (! in_array($found[1], $names, true)) {
                    return false;
                }
            } elseif (preg_match(self::OPENING, $body, $found, 0, $at) === 1) {
                if (! in_array($found[1], $names, true) || ! $this->hasListed($found[1], $found[2])) {
                    return false;
                }
            } else {
                return false;
            }

            $at += strlen($found[0]);
        }

        return true;
    }

    /**
     * @param  string  $element
     * @param  string  $attributes
     * @return bool
     */
    private function hasListed(string $element, string $attributes): bool
    {
        preg_match_all(self::ATTRIBUTE, $attributes, $found, PREG_SET_ORDER);

        foreach ($found as [, $name, $value]) {
            if (! $this->isListed($element, $name, htmlspecialchars_decode($value, ENT_QUOTES | ENT_HTML5))) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  string  $element
     * @param  string  $name
     * @param  string  $value
     * @return bool
     */
    private function isListed(string $element, string $name, string $value): bool
    {
        if ($name === 'href') {
            return $element === 'use' && str_starts_with($value, '#');
        }

        $isSvg = in_array($element, ScreenList::SVG_ELEMENTS, true);

        if ($name === 'style' || ($isSvg && in_array($name, ScreenList::SVG_STYLE_ATTRIBUTES, true))) {
            return $this->isStyle($value);
        }

        return in_array($name, ScreenList::ATTRIBUTES, true)
            || preg_match(ScreenList::FREE_ATTRIBUTE, $name) === 1
            || isset(ScreenList::HTML_ATTRIBUTES[$element])
                && in_array($name, ScreenList::HTML_ATTRIBUTES[$element], true)
            || ($isSvg && in_array($name, ScreenList::SVG_PLAIN_ATTRIBUTES, true));
    }
}
