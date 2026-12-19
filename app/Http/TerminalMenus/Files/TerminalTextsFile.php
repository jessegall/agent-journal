<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Files;

use App\Engine\Domains\DomainRegistry;
use App\Http\TerminalMenus\Contracts\PregeneratedFile;
use Illuminate\Contracts\Translation\Translator;
use Override;

/**
 * The texts the installer's and the terminal's scripts print, one to a line as its key, a tab and its text, with
 * :name marks for the values a script fills in; a script looks a text up by its key with print_text.
 */
final readonly class TerminalTextsFile implements PregeneratedFile
{
    /**
     * The part of the language file's keys that names a script's text.
     */
    private const string KEY_PREFIX = 'terminal_texts.';

    public function __construct(private Translator $translator, private DomainRegistry $domains) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function path(): string
    {
        return 'resources/terminal/texts.tsv';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contents(): string
    {
        $lines = $this->scriptLines();

        sort($lines);

        return implode("\n", $lines)."\n";
    }

    /**
     * The name and text of each script text, tab between.
     *
     * @return list<string>
     */
    private function scriptLines(): array
    {
        $lines = [];

        foreach ($this->languageFileNames() as $name) {
            foreach ((array) $this->translator->get($name) as $key => $text) {
                $isScriptText = str_starts_with((string) $key, self::KEY_PREFIX);

                if ($isScriptText) {
                    $lines[] = self::nameOf((string) $key)."\t{$text}";
                }
            }
        }

        return $lines;
    }

    /**
     * The names of the language files a script's text may stand in: the app's and that of each domain.
     *
     * @return list<string>
     */
    private function languageFileNames(): array
    {
        return ['core', ...array_map(DomainRegistry::keyOf(...), $this->domains->domains())];
    }

    /**
     * The key without the part that names a script's text.
     */
    private static function nameOf(string $key): string
    {
        $prefixLength = strlen(self::KEY_PREFIX);

        return substr($key, $prefixLength);
    }
}
