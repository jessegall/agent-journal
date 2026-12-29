<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * The fixed lines around the body of each screen, as the text of shell.html.
 */
final readonly class ScreenShell
{
    /**
     * The width of a page that follows the width of its reader.
     */
    public const string ANY_WIDTH = 'device-width';

    public function __construct(private string $template) {}

    /**
     * The whole file of a body with its width and its styles.
     */
    public function around(string $body, string $width = self::ANY_WIDTH, string ...$styles): string
    {
        return strtr(rtrim($this->template, "\n"), [
            '{{ width }}' => $width,
            '{{ style }}' => implode($styles),
            '{{ body }}' => $body,
        ]);
    }
}
