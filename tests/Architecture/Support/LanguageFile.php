<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Arr;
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
     * @param  array<string, string>  $texts  each text by its whole key
     */
    public function __construct(public array $texts) {}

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

        return new self(array_map(strval(...), Arr::dot(is_array($values) ? $values : [])));
    }

    /**
     * The file with these texts too, all in the order of their keys.
     *
     * @param  array<string, string>  $texts
     * @return self
     */
    public function with(array $texts): self
    {
        $all = [
            ...$this->texts,
            ...$texts,
        ];

        ksort($all);

        return new self($all);
    }

    /**
     * The code of the file.
     */
    public function written(): string
    {
        $segments = [];

        foreach ($this->texts as $key => $text) {
            $segments[Str::before($key, self::DOTTED)][] = '    '.self::quoted($key).' => '.self::quoted($text).',';
        }

        $blocks = [];

        foreach ($segments as $segment => $lines) {
            $blocks[] = '    // ----------[ '.Str::headline((string) $segment)." ]----------\n\n".implode("\n", $lines);
        }

        return "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n".implode("\n\n", $blocks)."\n];\n";
    }

    /**
     * The text as a string of PHP on one line.
     */
    private static function quoted(string $text): string
    {
        if (! str_contains($text, "\n")) {
            return "'".addcslashes($text, "'\\")."'";
        }

        return '"'.strtr($text, ['\\' => '\\\\', '"' => '\\"', '$' => '\\$', "\n" => '\\n']).'"';
    }
}
