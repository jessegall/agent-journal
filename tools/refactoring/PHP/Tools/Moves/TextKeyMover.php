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
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Moves texts to another key, also in the language file of another domain, with every place that looks them up, in PHP and
 * in Vue and TypeScript. Each move is one argument, or one line of a list; one that ends in .* moves every text under that
 * start of a key, and the start itself where the code names it:
 *
 *   php tools/refactor move-text-keys toolkits.image.save:profiles.image.save [--list=<file>] [--apply]
 *
 * In an extension the texts of a new owner get a language file of their own, in every locale that has the text.
 */
final class TextKeyMover extends RefactorTool implements ArgumentReceiver
{
    /**
     * The folders that hold frontend files.
     */
    private const array FRONTEND_FOLDERS = ['resources/js', 'domain'];

    /**
     * The end of a move that takes every text under the start of a key.
     */
    private const string EVERY_KEY = '.*';

    /**
     * The locale every text is written in.
     */
    private const string FIRST_LOCALE = 'en';

    /**
     * Each new start of a key by the old one, for code that names the start alone.
     *
     * @var array<string, string>
     */
    private array $starts = [];

    // ----------[ Steps ]----------

    /**
     * @param  array<string, string>  $moves  each new key, or start of a key, by the old one
     */
    public function __construct(private array $moves) {}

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
        return [$this->findKeys(...), $this->moveTexts(...), $this->moveKeys(...), $this->moveFrontendKeys(...)];
    }

    /**
     * Writes each move of the start of a key out as the moves of every key under it.
     */
    private function findKeys(CodebaseTree $tree): void
    {
        $languages = array_merge(...array_values(self::languagesByLocale($tree)));

        foreach ($this->moves as $old => $new) {
            if (! str_ends_with($old, self::EVERY_KEY)) {
                continue;
            }

            unset($this->moves[$old]);

            $start = substr($old, 0, -1);
            $newStart = substr($new, 0, -1);

            $this->starts[rtrim($start, '.')] = rtrim($newStart, '.');

            foreach (self::keysUnder($languages, $start) as $key) {
                $this->moves[$key] = $newStart.substr($key, strlen($start));
            }
        }
    }

    /**
     * Every key that begins with the start, with its owner; refused when no text has such a key.
     *
     * @param  array<string, TreeFile>  $languages
     * @param  string  $start
     * @return list<string>
     */
    private static function keysUnder(array $languages, string $start): array
    {
        $keys = [];

        foreach ($languages as $owner => $file) {
            foreach (array_keys(LanguageFile::of($file->statements)->texts) as $key) {
                $keys[] = "{$owner}.{$key}";
            }
        }

        $found = array_values(array_filter($keys, str_starts_with(?, $start)));

        if ($found === []) {
            throw new InvalidArgumentException("No text has a key under {$start}");
        }

        return $found;
    }

    /**
     * Takes each text out of the language file of its old key and puts it in the one of its new key.
     */
    private function moveTexts(CodebaseTree $tree): void
    {
        foreach (self::languagesByLocale($tree) as $locale => $languages) {
            $this->moveTextsOf($tree, $locale, $languages);
        }
    }

    /**
     * Moves the texts of one locale; the project has one, and each locale of an extension may lack some texts.
     *
     * @param  array<string, TreeFile>  $languages
     */
    private function moveTextsOf(CodebaseTree $tree, string $locale, array $languages): void
    {
        $taken = [];
        $added = [];

        foreach ($this->moves as $old => $new) {
            [$oldOwner, $oldKey] = self::splitKey($tree, $old);
            [$newOwner, $newKey] = self::splitKey($tree, $new);
            $isOptional = $tree->isPackage() && $locale !== self::FIRST_LOCALE;

            if ($isOptional && ! isset($languages[$oldOwner])) {
                continue;
            }

            $texts = self::textsOf($languages, $oldOwner);

            if (! array_key_exists($oldKey, $texts)) {
                if ($isOptional) {
                    continue;
                }

                throw new InvalidArgumentException("No text has the key {$old}.");
            }

            if (! $tree->isPackage() && LanguageFile::isPrompt($new)) {
                $languages[$newOwner] ??= self::promptsFileOf($tree, $languages, $newOwner);
            }

            if ($tree->isPackage()) {
                $languages[$newOwner] ??= $tree->textFile("{$tree->root()}/lang/{$locale}/{$newOwner}.php");
            }

            if (array_key_exists($newKey, self::textsOf($languages, $newOwner)) && ! array_key_exists($new, $this->moves)) {
                throw new InvalidArgumentException("Another text has the key {$new}.");
            }

            $taken[$oldOwner][$oldKey] = true;

            $added[$newOwner][$newKey] = $texts[$oldKey];
        }

        foreach ($languages as $owner => $file) {
            if (! isset($taken[$owner]) && ! isset($added[$owner])) {
                continue;
            }

            $left = array_diff_key(self::textsOf($languages, $owner), $taken[$owner] ?? []);
            $texts = new LanguageFile($left)->with($added[$owner] ?? []);

            if ($tree->isPackage() && $texts->texts === []) {
                $file->delete();
            } else {
                $file->rewriteText($texts->written());
            }
        }
    }

    /**
     * The owner of a key and what follows it: an extension has one file for each owner, also for its prompts.
     *
     * @return array{string, string}
     */
    private static function splitKey(CodebaseTree $tree, string $key): array
    {
        if (! $tree->isPackage()) {
            return LanguageFile::splitKey($key);
        }

        [$owner, $rest] = explode('.', $key, 2);

        return [$owner, $rest];
    }

    /**
     * The language files of each locale by the first part of their keys; the project's share one list.
     *
     * @return array<string, array<string, TreeFile>>
     */
    private static function languagesByLocale(CodebaseTree $tree): array
    {
        $languages = [self::FIRST_LOCALE => []];

        foreach ($tree->files('return [') as $file) {
            if (basename(dirname($file->path, 2)) === 'lang') {
                $locale = $tree->isPackage() ? basename(dirname($file->path)) : self::FIRST_LOCALE;

                $languages[$locale][LanguageFile::keyStartOf($file->path)] = $file;
            }
        }

        return $languages;
    }

    /**
     * The new file for the first prompts of an owner, beside its language file.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, TreeFile>  $languages
     * @param  string  $start
     * @return TreeFile
     */
    private static function promptsFileOf(CodebaseTree $tree, array $languages, string $start): TreeFile
    {
        $owner = explode('.', $start, 2)[0];
        $file = $languages[$owner] ?? throw new InvalidArgumentException("No language file holds the texts of {$owner}.");

        return $tree->textFile(dirname($file->path).'/'.LanguageFile::PROMPTS.'.php');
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
    private function moveKeys(CodebaseTree $tree): void
    {
        $keys = [...array_keys($this->moves), ...array_keys($this->starts)];

        foreach ($tree->files($keys) as $file) {
            foreach ($file->nodesOf(String_::class) as $string) {
                $key = $this->moves[$string->value] ?? $this->starts[$string->value] ?? null;

                if ($key !== null) {
                    $file->replace($string, new String_($key));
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

        foreach (self::frontendFiles($tree) as $file) {
            $code = strtr($file->committedCode(), $quoted);

            if ($code !== $file->committedCode()) {
                $file->rewriteText($code);
            }
        }
    }

    /**
     * The frontend files that may look a text up: the project's two folders of them, or all of an extension.
     *
     * @return list<TreeFile>
     */
    private static function frontendFiles(CodebaseTree $tree): array
    {
        if ($tree->isPackage()) {
            return $tree->packageTextFiles(['*.vue', '*.ts']);
        }

        $files = [];

        foreach (self::FRONTEND_FOLDERS as $folder) {
            array_push($files, ...$tree->textFilesUnder($tree->root().'/'.$folder, ['*.vue', '*.ts']));
        }

        return $files;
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
                    ToolFixtureCase::onPackage(
                        'the texts of an extension move to an owner it does not have yet, its prompts with them',
                        TextKeyMover::fromArguments(['shelves.*:library.*']),
                        'tests/Fixtures/RefactorTools/PackageTexts',
                    ),
                    new ToolFixtureCase(
                        'a text moves to the language file of another owner with its lookup, and a longer key stays',
                        TextKeyMover::fromArguments(['shelves.image.save:readers.image.save']),
                        [
                            'tests/Fixtures/RefactorTools/TextKeyMover/lang/en/shelves.php',
                            'tests/Fixtures/RefactorTools/TextKeyMover/lang/en/readers.php',
                            'tests/Fixtures/RefactorTools/TextKeyMover/ImageTexts.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'the first prompt of an owner makes its prompts file',
                        TextKeyMover::fromArguments(['lamps.states.root.lit:lamps.prompts.lit']),
                        [
                            'tests/Fixtures/RefactorTools/PromptTexts/domain/Lamps/lang/en/lamps.php',
                            'tests/Fixtures/RefactorTools/PromptTexts/domain/Lamps/LampState.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'every text under the start of a key moves, with the start the code names',
                        TextKeyMover::fromArguments(['lamps.menu.*:rooms.lamps.*']),
                        [
                            'tests/Fixtures/RefactorTools/TextKeyStarts/lang/en/lamps.php',
                            'tests/Fixtures/RefactorTools/TextKeyStarts/lang/en/rooms.php',
                            'tests/Fixtures/RefactorTools/TextKeyStarts/LampMenu.php',
                        ],
                    ),
                ];
            }
        };
    }
}
