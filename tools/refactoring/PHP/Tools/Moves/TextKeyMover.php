<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Moves;

use App\Engine\Options\Option;
use InvalidArgumentException;
use Override;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\LanguageFile;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Moves texts to another key, also in the language file of another domain, with every place that looks them up, in PHP and
 * in Vue and TypeScript. Each move is one argument, or one line of a list:
 *
 *   php tools/refactor move-text-keys toolkits.image.save:profiles.image.save [--list=<file>] [--apply]
 */
final class TextKeyMover extends RefactorTool implements ArgumentReceiver
{
    /**
     * The folders that hold frontend files.
     */
    private const array FRONTEND_FOLDERS = ['resources/js', 'domain'];

    // ----------[ Steps ]----------

    /**
     * @param  array<string, string>  $moves  each new key by the old one
     */
    public function __construct(private readonly array $moves) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $moves = [];

        foreach ($arguments as $argument) {
            [$old, $new] = [...explode(':', trim($argument)), null];

            $moves[$old] = Option::fromValue($new)->getOrThrow(new InvalidArgumentException("Write {$argument} as old.key:new.key."));
        }

        return new self($moves);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->moveTexts(...), $this->moveKeys(...), $this->moveFrontendKeys(...)];
    }

    /**
     * Takes each text out of the language file of its old key and puts it in the one of its new key.
     */
    private function moveTexts(CodebaseTree $tree): void
    {
        $languages = self::languageFilesOf($tree);
        $taken = [];
        $added = [];

        foreach ($this->moves as $old => $new) {
            [$oldOwner, $oldKey] = explode('.', $old, 2);
            [$newOwner, $newKey] = explode('.', $new, 2);

            $texts = self::textsOf($languages, $oldOwner);

            if (! array_key_exists($oldKey, $texts)) {
                throw new InvalidArgumentException("No text has the key {$old}.");
            }

            if (array_key_exists($newKey, self::textsOf($languages, $newOwner)) && ! array_key_exists($new, $this->moves)) {
                throw new InvalidArgumentException("Another text has the key {$new}.");
            }

            $taken[$oldOwner][$oldKey] = true;

            $added[$newOwner][$newKey] = $texts[$oldKey];
        }

        foreach ($languages as $owner => $file) {
            $left = array_diff_key(self::textsOf($languages, $owner), $taken[$owner] ?? []);
            $moved = $added[$owner] ?? [];

            if (isset($taken[$owner]) || $moved !== []) {
                $file->rewriteText(new LanguageFile($left)->with($moved)->written());
            }
        }
    }

    /**
     * The language files by the first part of their keys.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, TreeFile>
     */
    private static function languageFilesOf(CodebaseTree $tree): array
    {
        $languages = [];

        foreach ($tree->files('return [') as $file) {
            if (basename(dirname($file->path, 2)) === 'lang') {
                $languages[basename($file->path, '.php')] = $file;
            }
        }

        return $languages;
    }

    /**
     * The texts of an owner's language file by their keys.
     *
     * @param  array<string, TreeFile>  $languages
     * @param  string  $owner
     * @return array<string, string>
     */
    private static function textsOf(array $languages, string $owner): array
    {
        $file = $languages[$owner] ?? throw new InvalidArgumentException("No language file holds the texts of {$owner}.");

        return LanguageFile::of($file->statements)->texts;
    }

    /**
     * Gives every string of the code that is an old key the new one.
     */
    #[AllowsEveryFile('a key to move may be looked up in any file')]
    private function moveKeys(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(String_::class) as $string) {
                if (array_key_exists($string->value, $this->moves)) {
                    $file->replace($string, new String_($this->moves[$string->value]));
                }
            }
        }
    }

    /**
     * Gives every string of the frontend that is an old key the new one.
     */
    private function moveFrontendKeys(CodebaseTree $tree): void
    {
        $quoted = [];

        foreach ($this->moves as $old => $new) {
            $quoted["\"{$old}\""] = "\"{$new}\"";
            $quoted["'{$old}'"] = "'{$new}'";
        }

        foreach (self::FRONTEND_FOLDERS as $folder) {
            foreach ($tree->textFilesUnder($tree->root().'/'.$folder, ['*.vue', '*.ts']) as $file) {
                $code = strtr($file->code, $quoted);

                if ($code !== $file->code) {
                    $file->rewriteText($code);
                }
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool on two language files, a class and a component: the text and its lookups take the new key, and a longer key
     * that starts the same stays.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a text moves to the language file of another owner with its lookup, and a longer key stays',
                        TextKeyMover::fromArguments(['shelves.image.save:readers.image.save']),
                        [
                            'tests/Fixtures/RefactorTools/TextKeyMover/lang/en/shelves.php',
                            'tests/Fixtures/RefactorTools/TextKeyMover/lang/en/readers.php',
                            'tests/Fixtures/RefactorTools/TextKeyMover/ImageTexts.php',
                        ],
                    ),
                ];
            }
        };
    }
}
