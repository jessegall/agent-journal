<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Str;
use PhpParser\ConstExprEvaluator;
use PhpParser\Node;
use PhpParser\Node\Stmt\Return_;

/**
 * A language file: every key written out in full with its text on one line, in segments under a divider.
 */
final readonly class LanguageFile
{
    private const string DOTTED = '.';

    /**
     * The name of the language file that holds what is sent to agents, and the part of its keys after their owner.
     */
    public const string PROMPTS = 'prompts';

    /**
     * How many forms a text has that says something of its own for none.
     */
    private const int FORMS_OF_NONE_ONE_AND_MORE = 3;

    /**
     * @param  array<string, string>  $texts  each text by its whole key
     * @param  array<string, list<string>>  $lists  each list of words by its whole key
     */
    public function __construct(public array $texts, public array $lists = []) {}

    /**
     * The file whose code these statements are, nested or flat.
     *
     * @param  array<Node>  $statements
     * @return self
     */
    public static function of(array $statements): self
    {
        $returned = array_find($statements, static fn (Node $statement): bool => $statement instanceof Return_);

        $values = $returned instanceof Return_ && $returned->expr !== null
            ? new ConstExprEvaluator()->evaluateDirectly($returned->expr)
            : [];

        return self::ofValues(is_array($values) ? $values : []);
    }

    /**
     * The texts and the lists among the values, each by its whole key.
     *
     * @param  array<array-key, mixed>  $values
     * @param  string  $start  what stands before each key
     * @return self
     */
    private static function ofValues(array $values, string $start = ''): self
    {
        $texts = [];
        $lists = [];

        foreach ($values as $name => $value) {
            $key = $start.$name;

            if (! is_array($value)) {
                $texts[$key] = (string) $value;
            } elseif ($value !== [] && array_is_list($value)) {
                $lists[$key] = array_map(strval(...), $value);
            } else {
                $nested = self::ofValues($value, $key.self::DOTTED);
                $texts = [...$texts, ...$nested->texts];
                $lists = [...$lists, ...$nested->lists];
            }
        }

        return new self($texts, $lists);
    }

    /**
     * The start of every key of the language file at the path: its name, or its owner and prompts for a file of prompts.
     */
    public static function keyStartOf(string $path): string
    {
        $name = basename($path, '.php');

        if ($name !== self::PROMPTS) {
            return $name;
        }

        $isOfDomain = str_contains("/{$path}", '/domain/');
        $owner = $isOfDomain ? Str::kebab(basename(dirname($path, 3))) : 'core';

        return $owner.self::DOTTED.self::PROMPTS;
    }

    /**
     * The start of the key and what follows it: chat.prompts and name of chat.prompts.name, chat and title of chat.title.
     *
     * @param  string  $key
     * @return array{string, string}
     */
    public static function splitKey(string $key): array
    {
        [$owner, $rest] = explode(self::DOTTED, $key, 2);

        if (! self::isPrompt($key)) {
            return [$owner, $rest];
        }

        return [$owner.self::DOTTED.self::PROMPTS, Str::after($rest, self::DOTTED)];
    }

    /**
     * Whether the key is one of a text that is sent to agents.
     */
    public static function isPrompt(string $key): bool
    {
        $segments = explode(self::DOTTED, $key, 3);

        return count($segments) === 3 && $segments[1] === self::PROMPTS;
    }

    /**
     * The file with these texts too, all in the order of their keys.
     *
     * @param  array<string, string>  $texts
     * @return self
     */
    public function with(array $texts): self
    {
        $all = [...$this->texts, ...$texts];

        ksort($all);

        return new self($all, $this->lists);
    }

    /**
     * The code of the file.
     */
    public function written(): string
    {
        $written = $this->lines();
        $hasSegments = array_any(array_keys($written), str_contains(?, self::DOTTED));

        if (! $hasSegments) {
            $lines = array_values($written);

            return "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n".implode("\n", $lines)."\n];\n";
        }

        $segments = [];

        foreach ($written as $key => $line) {
            $segments[Str::before($key, self::DOTTED)][] = $line;
        }

        $blocks = [];

        foreach ($segments as $segment => $lines) {
            $blocks[] = '    // ----------[ '.Str::headline((string) $segment)." ]----------\n\n".implode("\n", $lines);
        }

        return "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n".implode("\n\n", $blocks)."\n];\n";
    }

    /**
     * The line of each text and list by its key; in the order of their keys once there is a list.
     *
     * @return array<string, string>
     */
    private function lines(): array
    {
        $lines = [];

        foreach ($this->texts as $key => $text) {
            $lines[$key] = self::lineOf($key, $text);
        }

        if ($this->lists === []) {
            return $lines;
        }

        foreach ($this->lists as $key => $words) {
            $quoted = implode(', ', array_map(self::quoted(...), $words));

            $lines[$key] = '    '.self::quoted($key)." => [{$quoted}],";
        }

        ksort($lines);

        return $lines;
    }

    /**
     * The line of one text.
     */
    private static function lineOf(string $key, string $text): string
    {
        return '    '.self::quoted($key).' => '.self::quoted(self::withNamedCounts($text)).',';
    }

    /**
     * The text with the count of each of its three forms named. Without them Laravel takes the forms of the language, which
     * are two in English, and gives the first form for one and the second for none.
     */
    private static function withNamedCounts(string $text): string
    {
        $forms = explode('|', $text);
        $isNamed = str_starts_with($text, '{') || str_starts_with($text, '[');

        if (count($forms) !== self::FORMS_OF_NONE_ONE_AND_MORE || $isNamed) {
            return $text;
        }

        [$none, $one, $more] = $forms;

        return "{0} {$none}|{1} {$one}|[2,*] {$more}";
    }

    /**
     * The text as a string of PHP on one line.
     */
    private static function quoted(string $text): string
    {
        if (! str_contains($text, "\n")) {
            return "'".addcslashes($text, "'\\")."'";
        }

        return '"'.strtr($text, [
            '\\' => '\\\\',
            '"' => '\\"',
            '$' => '\\$',
            "\n" => '\\n',
        ]).'"';
    }
}
