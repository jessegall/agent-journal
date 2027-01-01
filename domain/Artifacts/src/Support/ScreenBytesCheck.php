<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Still\PlayShell;
use Domain\Artifacts\Still\ScreenList;
use Domain\Artifacts\Still\ScreenMode;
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

    private const string PLAY_SHELL = __DIR__.'/../../resources/still/play.html';

    private const string PLAY_SCRIPT = __DIR__.'/../../resources/still/play.js';

    private const string PUBLIC_PLAY_SHELL = __DIR__.'/../../resources/still/play-public.html';

    private const string PUBLIC_PLAY_SCRIPT = __DIR__.'/../../resources/still/play-public.js';

    private const string SCREEN = '/\G<template data-journal-screen="[^"<]+"><style>((?:(?!<\/style>).)*+)<\/style>/s';

    private const string SCRIPT = '/\G<script>((?:(?!<\/script>).)*+)<\/script>/s';

    private const string END_OF_SCREEN = '</template>';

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

        return $this->isStyle($found[1]) && $this->readTags($found[2], 0, ScreenMode::Still) === strlen($found[2]);
    }

    /**
     * Whether a playing file holds the fixed lines, the script of the journal as it is, and screens of only the tags and
     * attributes of the list, with their scripts.
     */
    public function passesPlaying(string $file): bool
    {
        return $this->isPlayingFileOf($file, self::PLAY_SHELL, self::PLAY_SCRIPT, ScreenMode::Playing);
    }

    /**
     * Whether the playing file of a public copy passes, with the shell and the script of a public one.
     */
    public function passesPublicPlaying(string $file): bool
    {
        return $this->isPlayingFileOf($file, self::PUBLIC_PLAY_SHELL, self::PUBLIC_PLAY_SCRIPT, ScreenMode::Published);
    }

    /**
     * Whether the file holds the fixed lines, the script of that shell as it is, and only allowed screens.
     */
    private function isPlayingFileOf(string $file, string $shellPath, string $scriptPath, ScreenMode $mode): bool
    {
        if (preg_match('//u', $file) !== 1) {
            return false;
        }

        $shell = new PlayShell($this->files->get($shellPath), $this->files->get($scriptPath));
        $marked = $shell->around("\x03", "\x02");

        $pattern = strtr(preg_quote($marked, '/'), [
            "\x03" => '((?:(?!<\/style>).)*+)',
            "\x02" => '(.*)',
        ]);

        if (preg_match('/\A'.$pattern.'\z/s', $file, $found) !== 1) {
            return false;
        }

        return $this->isStyle($found[1]) && $this->areScreens($found[2], $mode);
    }

    /**
     * @param  string  $screens
     * @param  ScreenMode  $mode
     * @return bool
     */
    private function areScreens(string $screens, ScreenMode $mode): bool
    {
        $at = 0;

        while ($at < strlen($screens)) {
            if (preg_match(self::SCREEN, $screens, $found, 0, $at) !== 1 || ! $this->isStyle($found[1])) {
                return false;
            }

            $at = $this->readTags($screens, $at + strlen($found[0]), $mode);

            if (substr($screens, $at, strlen(self::END_OF_SCREEN)) !== self::END_OF_SCREEN) {
                return false;
            }

            $at += strlen(self::END_OF_SCREEN);
        }

        return true;
    }

    /**
     * Whether the style holds nothing forbidden.
     */
    private function isStyle(string $css): bool
    {
        $bare = preg_replace(self::CSS_STRING, '""', $css);

        return is_string($bare) && preg_match(self::CSS_FORBIDDEN, $bare) === 0 && preg_match('/<(?! )/', $css) === 0;
    }

    /**
     * Where the text and the tags of the list end that start at the place: the first `<` that begins anything else, or the
     * end of the text.
     */
    private function readTags(string $body, int $at, ScreenMode $mode): int
    {
        $names = [...ScreenList::HTML_ELEMENTS, ...ScreenList::SVG_ELEMENTS];
        $length = strlen($body);

        while ($at < $length) {
            $at += strcspn($body, '<', $at);

            if ($at >= $length) {
                break;
            }

            if ($mode->keepsScripts() && preg_match(self::SCRIPT, $body, $found, 0, $at) === 1) {
                if (preg_match(ScreenList::SCRIPT_BREAKERS, $found[1]) === 1) {
                    break;
                }
            } elseif (preg_match(self::CLOSING, $body, $found, 0, $at) === 1) {
                if (! in_array($found[1], $names, true)) {
                    break;
                }
            } elseif (preg_match(self::OPENING, $body, $found, 0, $at) === 1) {
                if (! in_array($found[1], $names, true) || ! $this->hasListed($found[1], $found[2], $mode)) {
                    break;
                }
            } else {
                break;
            }

            $at += strlen($found[0]);
        }

        return $at;
    }

    /**
     * Whether each attribute of the element is listed.
     *
     * @param  string  $element
     * @param  string  $attributes
     * @param  ScreenMode  $mode
     * @return bool
     */
    private function hasListed(string $element, string $attributes, ScreenMode $mode): bool
    {
        preg_match_all(self::ATTRIBUTE, $attributes, $found, PREG_SET_ORDER);

        foreach ($found as [, $name, $value]) {
            if ($mode->keepsScripts() && preg_match(ScreenList::EVENT_ATTRIBUTE, $name) === 1) {
                continue;
            }

            if ($mode->keepsScripts() && $element === 'a' && $name === 'href' && str_starts_with($value, '#')) {
                continue;
            }

            if ($name === ScreenList::ARTIFACT_NAME && ! $mode->namesArtifacts()) {
                return false;
            }

            if (! $this->isListed($element, $name, htmlspecialchars_decode($value, ENT_QUOTES | ENT_HTML5))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the element may have the attribute with this value.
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
