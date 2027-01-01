<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Moves;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Override;
use PhpParser\Node;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\LanguageFile;
use Tests\Support\ScanCache\DomainFileReader;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Moves texts to another key, also in the language file of another domain, with every place that looks them up, in PHP and
 * in Vue and TypeScript. Each move is one argument, or one line of a list; one that ends in .* moves every text under that
 * start of a key, and the start itself where the code names it or fills the rest in; a filled-in key that may fall
 * under it stands in the list of what is left:
 *
 *   php tools/refactor move-text-keys toolkits.image.save:profiles.image.save [--list=<file>] [--apply]
 *
 * In an extension the texts of a new owner get a language file of their own, in every locale that has the text, in the
 * lang/ folder of the domain the owner names.
 */
final class TextKeyMover extends RefactorTool implements ArgumentReceiver
{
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

    /**
     * What the run saw and did not change, one line for each place.
     *
     * @var list<string>
     */
    public private(set) array $left = [];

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
        return [
            $this->findKeys(...),
            $this->moveTexts(...),
            $this->moveKeys(...),
            $this->moveFilledKeys(...),
            $this->moveFrontendKeys(...),
            $this->report(...),
        ];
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
     * @param  CodebaseTree  $tree
     * @param  string  $locale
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
                $languages[$newOwner] ??= self::newFileOf($tree, $newOwner, $languages[$oldOwner]);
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
            $lists = LanguageFile::of($file->statements)->lists;
            $texts = new LanguageFile($left, $lists)->with($added[$owner] ?? []);

            if ($tree->isPackage() && $texts->texts === [] && $lists === []) {
                $file->delete();
            } else {
                $file->rewriteText($texts->written());
            }
        }
    }

    /**
     * The new language file of an extension's owner: in the domain the owner names, else beside the file its texts
     * come from.
     */
    private static function newFileOf(CodebaseTree $tree, string $owner, TreeFile $source): TreeFile
    {
        $folder = dirname($source->path);
        $locale = basename($folder);
        $domains = self::domainFoldersNamedBy($tree, $owner);

        foreach ($domains as $domain) {
            $folder = "{$tree->root()}/domain/{$domain}/lang/{$locale}";
        }

        return $tree->textFile("{$folder}/{$owner}.php");
    }

    /**
     * The domain of an extension of several whose texts the owner holds, the longest name first; none for an owner that
     * names no domain.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $owner
     * @return list<string>
     */
    private static function domainFoldersNamedBy(CodebaseTree $tree, string $owner): array
    {
        $start = "{$tree->root()}/domain/";
        $files = array_filter(DomainFileReader::extensionFiles($tree->root()), str_starts_with(?, $start));
        $names = array_map(static fn (string $file): string => Str::before(Str::after($file, $start), '/'), $files);

        $named = array_filter(
            array_unique($names),
            static fn (string $name): bool => str_ends_with("_{$owner}", '_'.Str::snake($name)),
        );

        usort($named, static fn (string $first, string $second): int => strlen($second) <=> strlen($first));

        return array_slice($named, 0, 1);
    }

    /**
     * The owner of a key and what follows it: an extension has one file for each owner, also for its prompts.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $key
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
     * @param  CodebaseTree  $tree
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
     * Gives each key the code fills in, such as "shelves.state.{$state}" or 'shelves.state.'.$state, its new start.
     */
    private function moveFilledKeys(CodebaseTree $tree): void
    {
        $owners = array_map(static fn (string $start): string => explode('.', $start)[0], array_keys($this->starts));

        foreach ($tree->files(array_values(array_unique($owners))) as $file) {
            foreach ($file->nodesOf(InterpolatedString::class) as $string) {
                $this->moveInterpolated($file, $string);
            }

            foreach ($file->nodesOf(String_::class) as $string) {
                if (str_ends_with($string->value, '.')) {
                    $this->moveJoined($file, $string);
                }
            }
        }
    }

    /**
     * Puts a new string in the place of one that starts a moved key, as the printer cannot keep a part.
     */
    private function moveInterpolated(TreeFile $file, InterpolatedString $string): void
    {
        $parts = $string->parts;
        $first = $parts[0];

        if (! $first instanceof InterpolatedStringPart) {
            return;
        }

        foreach ($this->movedStartOf($file, $string, $first->value) as $moved) {
            $parts[0] = new InterpolatedStringPart($moved);

            $file->replace($string, new InterpolatedString($parts, ['kind' => $string->getAttribute('kind')]));
        }
    }

    /**
     * Gives the start of a key that is joined to the rest its new one.
     */
    private function moveJoined(TreeFile $file, String_ $string): void
    {
        foreach ($this->movedStartOf($file, $string, $string->value) as $moved) {
            $file->replace($string, new String_($moved));
        }
    }

    /**
     * The new form of the written start of a filled-in key; none when no moved text has a key that starts so. One that
     * stops before the moved start is noted as left.
     *
     * @param  TreeFile  $file
     * @param  Node  $node
     * @param  string  $written
     * @return Option<string>
     */
    private function movedStartOf(TreeFile $file, Node $node, string $written): Option
    {
        foreach ($this->starts as $old => $new) {
            if (str_starts_with($written, "{$old}.") && $this->startsMovedKey($written)) {
                return new Some($new.substr($written, strlen($old)));
            }

            if ($written !== "{$old}." && str_starts_with("{$old}.", $written) && str_ends_with($written, '.')) {
                $this->left[] = "{$file->path}:{$node->getStartLine()} {$written}… may fill in a key under {$old}";
            }
        }

        return new None();
    }

    /**
     * Whether a key that moves starts with the written text.
     */
    private function startsMovedKey(string $written): bool
    {
        return array_any(array_keys($this->moves), static fn (string $key): bool => str_starts_with($key, $written));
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

        $quoted += $this->filledFrontendStarts();

        foreach ($tree->frontendFiles() as $file) {
            $code = strtr($file->committedCode(), $quoted);

            if ($code !== $file->committedCode()) {
                $file->rewriteText($code);
            }
        }
    }

    /**
     * Each way the frontend writes the start of a moved key it fills in, by the way it was written.
     *
     * @return array<string, string>
     */
    private function filledFrontendStarts(): array
    {
        $written = [];

        foreach ($this->starts as $old => $new) {
            foreach (array_filter(array_keys($this->moves), str_starts_with(?, "{$old}.")) as $key) {
                $rest = substr($key, strlen($old) + 1);
                $segments = array_slice(explode('.', $rest), 0, -1);

                for ($length = 0; $length <= count($segments); $length++) {
                    $taken = array_slice($segments, 0, $length);
                    $start = implode(array_map(static fn (string $segment): string => "{$segment}.", $taken));

                    $written["`{$old}.{$start}"] = "`{$new}.{$start}";
                    $written["\"{$old}.{$start}\""] = "\"{$new}.{$start}\"";
                    $written["'{$old}.{$start}'"] = "'{$new}.{$start}'";
                }
            }
        }

        return $written;
    }

    /**
     * Prints the filled-in keys the run could not judge.
     */
    private function report(CodebaseTree $tree): void
    {
        if ($this->left === []) {
            return;
        }

        $this->left = array_values(array_unique(array_map(
            static fn (string $line): string => Str::remove("{$tree->root()}/", $line),
            $this->left,
        )));

        $count = count($this->left);
        $lines = array_map(static fn (string $line): string => "  {$line}\n", $this->left);

        fwrite(STDERR, "Left as it is ({$count} places):\n".implode($lines));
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
                    ToolFixtureCase::onPackage(
                        'the first text of a domain makes its file in that domain',
                        TextKeyMover::fromArguments(['library_shelves.loan.*:library_loans.loan.*']),
                        'tests/Fixtures/RefactorTools/BundleTexts',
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
