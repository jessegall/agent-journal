<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Files;

use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Illuminate\Contracts\Translation\Translator;
use Override;

/**
 * The texts the installer's and the terminal's scripts print, one to a line as its key, a tab and its text, with
 * :name marks for the values a script fills in; a script looks a text up by its key with text_of.
 */
final readonly class TerminalTextsFile implements PregeneratedFile
{
    /**
     * The part of the language file's keys that names a script's text.
     */
    private const string KEY_PREFIX = 'terminal_texts.';

    public function __construct(private Translator $translator) {}

    #[Override]
    public function path(): string
    {
        return 'resources/terminal/texts.tsv';
    }

    #[Override]
    public function contents(): string
    {
        $lines = [];

        foreach ((array) $this->translator->get('core') as $key => $text) {
            $isScriptText = str_starts_with((string) $key, self::KEY_PREFIX);

            if ($isScriptText) {
                $name = substr((string) $key, strlen(self::KEY_PREFIX));

                $lines[] = "{$name}\t{$text}";
            }
        }

        sort($lines);

        return implode("\n", $lines)."\n";
    }
}
