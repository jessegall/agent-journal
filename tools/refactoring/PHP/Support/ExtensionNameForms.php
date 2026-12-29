<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Extensions\Reading\ExtensionName;
use Illuminate\Support\Str;
use Tools\Refactoring\PHP\Support\Exceptions\ExtensionRenameRefused;

/**
 * Every writing of an extension's name and the one it becomes, read from a text without guessing: what stands inside
 * another word is left and told.
 */
final readonly class ExtensionNameForms
{
    /**
     * @param  list<NameForm>  $forms  the longest old writing first
     * @param  list<NameForm>  $titles  the writings a person reads, which a test may hold as what it expects
     * @param  list<string>  $shortened  the words of the old name the new one writes out in full
     */
    private function __construct(private array $forms, private array $titles, private array $shortened) {}

    /**
     * The writings that change from the old name to the new one.
     */
    public static function between(ExtensionName $old, ExtensionName $new): self
    {
        $titles = self::changed([
            [Str::headline($old->key), Str::headline($new->key), NameFormShape::Apart],
            [ucfirst(self::wordsOf($old)), ucfirst(self::wordsOf($new)), NameFormShape::Apart],
            [self::wordsOf($old), self::wordsOf($new), NameFormShape::Apart],
        ]);
        $code = self::changed([
            [$old->package, $new->package, NameFormShape::Apart],
            [$old->studly(), $new->studly(), NameFormShape::Studly],
            [lcfirst($old->studly()), lcfirst($new->studly()), NameFormShape::Camel],
            [Str::snake($old->studly()), Str::snake($new->studly()), NameFormShape::Apart],
            [strtoupper(Str::snake($old->studly())), strtoupper(Str::snake($new->studly())), NameFormShape::Capitals],
            [$old->key, $new->key, NameFormShape::Apart],
        ]);
        $forms = self::oneForEachWriting([...$code, ...$titles]);

        usort($forms, static fn (NameForm $first, NameForm $second): int => strlen($second->old) <=> strlen($first->old));

        return new self($forms, $titles, self::shortenedBetween($old, $new));
    }

    /**
     * The text with each writing that stands on its own renamed.
     *
     * @param  bool  $keepsTitles  whether what a person reads stays, such as in a test
     */
    public function renamed(string $text, bool $keepsTitles = false): string
    {
        $renamedPieces = [];
        $from = 0;

        foreach ($this->found($text) as [$at, $form]) {
            if ($keepsTitles && in_array($form, $this->titles, true)) {
                continue;
            }

            $renamedPieces[] = substr($text, $from, $at - $from).$form->new;
            $from = $at + strlen($form->old);
        }

        $renamedPieces[] = substr($text, $from);

        return implode($renamedPieces);
    }

    /**
     * The places the text still writes the old name after renaming it: each with its line and why it stays.
     *
     * @return list<array{int, string}>
     */
    public function left(string $text, bool $keepsTitles = false): array
    {
        $left = [];

        foreach ($this->found($text) as [$at, $form]) {
            if ($keepsTitles && in_array($form, $this->titles, true)) {
                $left[] = [self::lineAt($text, $at), "a text in a test: {$form->old}"];
            }
        }

        $renamed = $this->renamed($text, $keepsTitles);

        foreach ($this->forms as $form) {
            foreach (self::placesOf($form->old, $renamed) as $at) {
                if (! $form->isRenamedAt($renamed, $at) && ! $form->standsAt($renamed, $at)) {
                    $left[] = [self::lineAt($renamed, $at), "inside another word: {$form->old}"];
                }
            }
        }

        foreach ($this->shortened as $word) {
            foreach ([ucfirst($word), $word] as $written) {
                foreach (self::placesOf($written, $renamed) as $at) {
                    if ($this->isShortForm($renamed, $at, $written)) {
                        $left[] = [self::lineAt($renamed, $at), "a short form: {$written}"];
                    }
                }
            }
        }

        return array_values(array_unique($left, SORT_REGULAR));
    }

    /**
     * Whether a name, such as that of a method or a file, holds the old name or a short form of it on its own.
     */
    public function isNamedIn(string $name): bool
    {
        if ($this->found($name) !== []) {
            return true;
        }

        foreach ($this->shortened as $word) {
            foreach ([ucfirst($word), $word] as $written) {
                if (array_any(self::placesOf($written, $name), fn (int $at): bool => $this->isShortForm($name, $at, $written))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Where each writing stands on its own, in order and without overlap, the longest first at one place.
     *
     * @return list<array{int, NameForm}>
     */
    private function found(string $text): array
    {
        $places = [];

        foreach ($this->forms as $form) {
            foreach (self::placesOf($form->old, $text) as $at) {
                if (! isset($places[$at]) && ! $form->isRenamedAt($text, $at) && $form->standsAt($text, $at)) {
                    $places[$at] = $form;
                }
            }
        }

        ksort($places);

        $found = [];
        $end = 0;

        foreach ($places as $at => $form) {
            if ($at >= $end) {
                $found[] = [$at, $form];
                $end = $at + strlen($form->old);
            }
        }

        return $found;
    }

    /**
     * Whether the short word stands here as a word of its own, outside the old and the new name.
     */
    private function isShortForm(string $text, int $at, string $word): bool
    {
        $after = $text[$at + strlen($word)] ?? ' ';
        $before = $at === 0 ? ' ' : $text[$at - 1];
        $startsWord = ctype_upper($word[0]) || ! ctype_alpha($before);

        return $startsWord && ! ctype_lower($after);
    }

    /**
     * @return list<int>
     */
    private static function placesOf(string $word, string $text): array
    {
        $places = [];
        $at = strpos($text, $word);

        while ($at !== false) {
            $places[] = $at;
            $at = strpos($text, $word, $at + 1);
        }

        return $places;
    }

    private static function lineAt(string $text, int $at): int
    {
        return substr_count($text, "\n", 0, $at) + 1;
    }

    /**
     * The name in lower words.
     */
    private static function wordsOf(ExtensionName $name): string
    {
        return str_replace('-', ' ', $name->key);
    }

    /**
     * @param  list<array{string, string, NameFormShape}>  $writings
     * @return list<NameForm>
     */
    private static function changed(array $writings): array
    {
        $forms = [];

        foreach ($writings as [$old, $new, $shape]) {
            if ($old !== $new) {
                $forms[] = new NameForm($old, $new, $shape);
            }
        }

        return $forms;
    }

    /**
     * The forms with each old writing once; refused when one old writing would become two, as with a name of one word.
     *
     * @param  list<NameForm>  $forms
     * @return list<NameForm>
     */
    private static function oneForEachWriting(array $forms): array
    {
        $kept = [];

        foreach ($forms as $form) {
            $known = $kept[$form->old] ?? $form;

            if ($known->new !== $form->new) {
                throw ExtensionRenameRefused::writingTwice($form->old, $known->new, $form->new);
            }

            $kept[$form->old] = $known;
        }

        return array_values($kept);
    }

    /**
     * The words of the old name that the word at their place in the new name starts with and writes out.
     *
     * @return list<string>
     */
    private static function shortenedBetween(ExtensionName $old, ExtensionName $new): array
    {
        $newWords = explode('-', $new->key);
        $shortened = [];

        foreach (explode('-', $old->key) as $place => $word) {
            $written = $newWords[$place] ?? $word;

            if ($written !== $word && str_starts_with($written, $word)) {
                $shortened[] = $word;
            }
        }

        return $shortened;
    }
}
