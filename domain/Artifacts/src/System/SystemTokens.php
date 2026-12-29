<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Enums\TokensFault;
use Illuminate\Support\Str;

/**
 * The colours and sizes `tokens.json` of a design system names, read as values and nothing else.
 */
final readonly class SystemTokens
{
    /**
     * The most bytes the file holds.
     */
    public const int BYTE_LIMIT = 256 * 1024;

    /**
     * The most groups the file holds.
     */
    public const int GROUPS_LIMIT = 40;

    /**
     * The most themes the file holds, as every value is written again for each.
     */
    public const int THEME_LIMIT = 8;

    /**
     * The group whose values are colours.
     */
    private const string COLOURS = 'color';

    private const string NAME = '/\A[A-Za-z0-9_-]{1,64}\z/';

    /**
     * What a value may not hold, so it never ends its own line of CSS.
     */
    private const string BREAKS = '/[;{}<>\\\\\x00-\x1F\x7F]|\/\*/';

    private const int VALUE_LIMIT = 300;

    /**
     * The most values one group holds.
     */
    private const int GROUP_LIMIT = 500;

    private const string COLOUR = '/\A(#[0-9a-f]{3,8}|(rgb|rgba|hsl|hsla|oklch|oklab|lab|lch)\([0-9a-z%., \/+-]*\))\z/i';

    /**
     * @param  list<string>  $themes
     * @param  array<string, list<SystemToken>>  $groups  each by the name of its group
     * @param  array<string, string>  $families
     */
    private function __construct(private array $themes, private array $groups, private array $families) {}

    /**
     * Why the file is not taken; none when it is, or when it is no JSON object.
     *
     * @param  string  $json
     * @return Option<TokensFault>
     */
    public static function faultIn(string $json): Option
    {
        if (strlen($json) > self::BYTE_LIMIT) {
            return new Some(TokensFault::TooLarge);
        }

        $tokens = json_decode($json, true, 32);

        if (! is_array($tokens)) {
            return new None();
        }

        $groups = array_filter(
            $tokens,
            static fn (mixed $group): bool => is_array($group) && is_array($group['tokens'] ?? null),
        );

        if (count($groups) > self::GROUPS_LIMIT) {
            return new Some(TokensFault::TooManyGroups);
        }

        $themes = $tokens[self::COLOURS]['themes'] ?? [];

        if (is_array($themes) && count($themes) > self::THEME_LIMIT) {
            return new Some(TokensFault::TooManyThemes);
        }

        return new None();
    }

    /**
     * The values of the file; none when it is no JSON object or larger than it may be.
     *
     * @param  string  $json
     * @return Option<self>
     */
    public static function read(string $json): Option
    {
        $tokens = strlen($json) <= self::BYTE_LIMIT ? json_decode($json, true, 32) : [];

        if (! is_array($tokens) || array_is_list($tokens)) {
            return new None();
        }

        $groups = [];

        foreach ($tokens as $group => $content) {
            if (preg_match(self::NAME, (string) $group) !== 1 || count($groups) >= self::GROUPS_LIMIT) {
                continue;
            }

            $entries = is_array($content) && is_array($content['tokens'] ?? null) ? $content['tokens'] : [];
            $read = self::tokensOf($entries);

            if ($read !== []) {
                $groups[(string) $group] = $read;
            }
        }

        return new Some(new self(self::themesOf($tokens), $groups, self::familiesOf($tokens)));
    }

    /**
     * Each value as a custom property, for the first theme and for each theme by its name.
     */
    public function css(): string
    {
        $themes = $this->themes === [] ? [''] : $this->themes;
        $first = $themes[0];
        $shared = [];

        foreach ($this->families as $name => $family) {
            $shared[] = "--font-{$name}:{$family}";
        }

        $byTheme = array_fill_keys($themes, []);

        foreach (array_merge(...array_values($this->groups)) as $token) {
            if (array_keys($token->values) === ['']) {
                $shared[] = "--{$token->name}:{$token->values['']}";

                continue;
            }

            foreach ($themes as $theme) {
                if (Option::fromValue($token->valueIn($theme))->isDefined()) {
                    $byTheme[$theme][] = "--{$token->name}:{$token->valueIn($theme)}";
                }
            }
        }

        $css = $shared === [] ? [] : [':root{'.implode(';', $shared).'}'];

        foreach ($byTheme as $theme => $values) {
            if ($values === []) {
                continue;
            }

            $selector = match (true) {
                Option::fromValue($theme)->isEmpty() => ':root',
                $theme === $first => ":root,[data-theme=\"{$theme}\"]",
                default => "[data-theme=\"{$theme}\"]",
            };

            $css[] = $selector.'{'.implode(';', $values).'}';
        }

        return implode("\n", $css)."\n";
    }

    /**
     * The colours that are one for sure, each as it looks in the first theme and in the others.
     *
     * @return list<SystemToken>
     */
    public function colours(): array
    {
        return array_values(array_filter(
            $this->groups[self::COLOURS] ?? [],
            static fn (SystemToken $token): bool => array_all(
                $token->values,
                static fn (string $value): bool => preg_match(self::COLOUR, $value) === 1,
            ),
        ));
    }

    /**
     * The names of the themes, the first one first.
     *
     * @return list<string>
     */
    public function themes(): array
    {
        return $this->themes;
    }

    /**
     * The values of each group as texts by their names, for one who draws with them.
     *
     * @return array<string, array<string, array<string, string>|string>>
     */
    public function values(): array
    {
        $values = $this->families === [] ? [] : ['fonts' => $this->families];

        foreach ($this->groups as $group => $tokens) {
            foreach ($tokens as $token) {
                $values[$group][$token->name] = array_keys($token->values) === [''] ? $token->values[''] : $token->values;
            }
        }

        return $values;
    }

    /**
     * How many fonts it names.
     */
    public function fontCount(): int
    {
        return count($this->families);
    }

    /**
     * How many sizes of text it names.
     */
    public function textSizeCount(): int
    {
        return count($this->groups['textSize'] ?? []);
    }

    /**
     * @param  array<array-key, mixed>  $entries
     * @return list<SystemToken>
     */
    private static function tokensOf(array $entries): array
    {
        $tokens = [];

        foreach (array_slice($entries, 0, self::GROUP_LIMIT) as $entry) {
            $name = is_array($entry) && is_string($entry['name'] ?? null) ? $entry['name'] : '';
            $values = is_array($entry) ? self::valuesOf($entry['value'] ?? null) : [];

            if (preg_match(self::NAME, $name) === 1 && $values !== []) {
                $usage = Option::when(is_string($entry['usage'] ?? null), static fn () => Str::limit($entry['usage'], self::VALUE_LIMIT));

                $tokens[] = new SystemToken($name, $values, $usage);
            }
        }

        return $tokens;
    }

    /**
     * @param  mixed  $value  a text or a number, or one for each theme
     * @return array<string, string>
     */
    private static function valuesOf(mixed $value): array
    {
        $values = [];

        $themed = is_array($value) ? $value : ['' => $value];

        foreach ($themed as $theme => $text) {
            $isName = Option::fromValue($theme)->isEmpty() || preg_match(self::NAME, (string) $theme) === 1;

            if ($isName && self::isValue($text)) {
                $values[(string) $theme] = (string) $text;
            }
        }

        return $values;
    }

    /**
     * Whether it is one value of CSS that stays on its own line.
     */
    private static function isValue(mixed $text): bool
    {
        if (! is_string($text) && ! is_int($text) && ! is_float($text)) {
            return false;
        }

        $value = (string) $text;

        return Option::fromValue($value)->isDefined() && strlen($value) <= self::VALUE_LIMIT && preg_match(self::BREAKS, $value) !== 1;
    }

    /**
     * @param  array<array-key, mixed>  $tokens
     * @return list<string>
     */
    private static function themesOf(array $tokens): array
    {
        $listed = $tokens[self::COLOURS]['themes'] ?? [];
        $ids = [];

        $themes = is_array($listed) ? $listed : [];

        foreach (array_slice($themes, 0, self::THEME_LIMIT) as $theme) {
            if (is_array($theme) && is_string($theme['id'] ?? null) && preg_match(self::NAME, $theme['id']) === 1) {
                $ids[] = $theme['id'];
            }
        }

        return $ids;
    }

    /**
     * @param  array<array-key, mixed>  $tokens
     * @return array<string, string>
     */
    private static function familiesOf(array $tokens): array
    {
        $listed = $tokens['type']['families'] ?? [];
        $families = [];

        $named = is_array($listed) ? $listed : [];

        foreach ($named as $name => $family) {
            if (preg_match(self::NAME, (string) $name) === 1 && self::isValue($family)) {
                $families[(string) $name] = (string) $family;
            }
        }

        return $families;
    }
}
