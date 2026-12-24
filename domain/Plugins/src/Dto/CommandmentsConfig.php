<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * What a project says in its own .commandments/config.json about which files are judged and which rules are off. Only
 * these lists are read: a rule the project wrote itself never runs in a check.
 */
final readonly class CommandmentsConfig
{
    /**
     * @param  list<string>  $paths  the folders that are judged; empty for every folder
     * @param  list<string>  $excluded  the folders and patterns that are left out
     * @param  list<string>  $disabledRules  the rules that are off, by their id
     */
    private function __construct(private array $paths, private array $excluded, private array $disabledRules) {}

    /**
     * The config of a project that has none: every file and every rule.
     */
    public static function none(): self
    {
        return new self([], [], []);
    }

    /**
     * The config the text holds; none when it is no JSON object.
     *
     * @return Option<self>
     */
    public static function fromJson(string $json): Option
    {
        $config = json_decode($json, true);

        if (! is_array($config)) {
            return new None();
        }

        $disabled = array_map(self::ruleOf(...), self::textsOf(Arr::flatten(Arr::wrap($config['disable'] ?? []))));

        return new Some(new self(
            self::textsOf($config['paths'] ?? []),
            self::textsOf($config['exclude'] ?? []),
            $disabled,
        ));
    }

    /**
     * Whether the project has the file judged.
     */
    public function judges(string $path): bool
    {
        if ($this->paths !== [] && ! self::isHeldByAny($this->paths, $path)) {
            return false;
        }

        return ! self::isHeldByAny($this->excluded, $path);
    }

    /**
     * Whether one of the patterns holds the path.
     *
     * @param  list<string>  $patterns
     * @param  string  $path
     * @return bool
     */
    private static function isHeldByAny(array $patterns, string $path): bool
    {
        return array_any($patterns, self::holds(?, $path));
    }

    /**
     * Whether the project turned the rule off.
     */
    public function isDisabled(string $rule): bool
    {
        return in_array($rule, $this->disabledRules, true);
    }

    /**
     * Whether the path is the one the pattern names or lies in a folder it names. A pattern that opens with two stars
     * names its folder wherever it lies.
     */
    private static function holds(string $pattern, string $path): bool
    {
        $isAnywhere = str_starts_with($pattern, '**/');
        $quoted = preg_quote(trim(Str::after($pattern, '**/'), '/'), '#');
        $start = $isAnywhere ? '(?:.*/)?' : '';

        $expression = strtr($quoted, [
            '\*' => '.*',
            '\?' => '.',
        ]);

        return preg_match("#^{$start}{$expression}(?:/.*)?$#", $path) === 1;
    }

    /**
     * The id of the rule a name in the config stands for, such as inline-argument for InlineArgument and
     * php/InlineArgumentDetector.
     */
    private static function ruleOf(string $name): string
    {
        return Str::kebab(Str::chopEnd(Str::afterLast($name, '/'), 'Detector'));
    }

    /**
     * The texts among the values.
     *
     * @return list<string>
     */
    private static function textsOf(mixed $values): array
    {
        return array_values(array_filter(Arr::wrap($values), is_string(...)));
    }
}
