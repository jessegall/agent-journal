<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * The fixed lines of a playing file, as the text of play.html, and the script of the journal that shows its screens.
 */
final readonly class PlayShell
{
    public function __construct(private string $template, private string $script) {}

    /**
     * The one screen as it waits in the file, with its own styles beside what it holds.
     */
    public function screen(string $name, string $css, string $body): string
    {
        $named = htmlspecialchars($name, ENT_COMPAT | ENT_HTML5, 'UTF-8');

        return "<template data-journal-screen=\"{$named}\"><style>{$css}</style>{$body}</template>";
    }

    /**
     * The whole file of the styles all screens share and the screens after them.
     */
    public function around(string $css, string $screens): string
    {
        return strtr(rtrim($this->template, "\n"), [
            '{{ style }}' => $css,
            '{{ screens }}' => $screens,
            '{{ script }}' => rtrim($this->script, "\n"),
        ]);
    }
}
