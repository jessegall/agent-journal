<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Support\LanguageFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\Texts\TextKeyName;

/**
 * Writes the texts a page in the browser looks up itself, from the language files to one TypeScript file, so a key that does not
 * exist is a type error. Takes no arguments.
 */
final class FrontendTextWriter extends RefactorTool
{
    /**
     * The written.
     */
    private const string WRITTEN = '/resources/js/generated/texts.ts';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeTexts(...)];
    }

    /**
     * Writes the one file.
     */
    private function writeTexts(CodebaseTree $tree): void
    {
        $texts = [];

        foreach ($tree->files('return [') as $file) {
            if (str_contains($file->path, '/lang/en/')) {
                $owner = basename($file->path, '.php');
                $texts += self::frontendTextsOf($owner, LanguageFile::of($file->statements));
            }
        }

        ksort($texts);

        $file = $tree->textFile($tree->root().self::WRITTEN);

        $file->rewriteText(self::codeOf($texts));
    }

    /**
     * The texts of an owner that a page looks up, each by its whole key.
     *
     * @param  string  $owner
     * @param  LanguageFile  $language
     * @return array<string, string>
     */
    public static function frontendTextsOf(string $owner, LanguageFile $language): array
    {
        $texts = [];

        foreach ($language->texts as $key => $text) {
            if (str_starts_with($key, TextKeyName::FRONTEND.'.')) {
                $texts["{$owner}.{$key}"] = $text;
            }
        }

        return $texts;
    }

    /**
     * The TypeScript file with the texts.
     *
     * @param  array<string, string>  $texts
     * @return string
     */
    private static function codeOf(array $texts): string
    {
        $written = json_encode((object) $texts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return "/** Written by php tools/refactor frontend-texts from the language files; change a text there. */\n"
            ."export const texts = {$written} as const;\n";
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            public function test_only_the_texts_of_the_browser_are_written_by_their_whole_key(): void
            {
                $language = new LanguageFile([
                    'frontend.card.close' => 'Close',
                    'pages.index.title' => 'Notes',
                ]);

                $this->assertSame(['notes.frontend.card.close' => 'Close'], FrontendTextWriter::frontendTextsOf('notes', $language));
            }
        };
    }
}
