<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Attributes\RawData;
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

    /**
     * A value that stands for the value of another colour, by its name.
     */
    private const string REFERENCE = '/\A\{([A-Za-z0-9_-]{1,64})\}\z/';

    /**
     * The most names followed to reach a value.
     */
    private const int REFERENCE_LIMIT = 8;

    private const string COLOUR = '/\A(#[0-9a-f]{3,8}|(rgb|rgba|hsl|hsla|oklch|oklab|lab|lch)\([0-9a-z%., \/+-]*\))\z/i';

    /**
     * @param  list<string>  $themes
     * @param  array<string, list<SystemToken>>  $groups  each by the name of its group
     * @param  array<string, string>  $families
     * @param  list<SystemTextStyle>  $textStyles
     */
    private function __construct(
        private array $themes,
        #[RawData('the groups of a tokens file as it was uploaded')]
        private array $groups,
        private array $families,
        private array $textStyles,
    ) {}

    /**
     * The values of a system that names none.
     */
    public static function none(): self
    {
        return new self([], [], [], []);
    }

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
        $tokens = self::decodedTokens($json);

        if (array_is_list($tokens)) {
            return new None();
        }

        $groups = [];

        foreach ($tokens as $group => $content) {
            if (preg_match(self::NAME, (string) $group) !== 1 || count($groups) >= self::GROUPS_LIMIT) {
                continue;
            }

            $entries = is_array($content) && is_array($content['tokens'] ?? null) ? $content['tokens'] : [];
            $read = self::tokensOf(self::followedEntries($group, $entries));

            if ($read !== []) {
                $groups[(string) $group] = $read;
            }
        }

        $themes = self::themesOf($tokens);

        return new Some(new self($themes, $groups, self::familiesOf($tokens), SystemTextStyle::allOf($tokens)));
    }

    /**
     * Each value as a custom property, for the first theme and for each theme by its name.
     */
    public function css(): string
    {
        $themes = $this->themes === [] ? [SystemToken::EVERY_THEME] : $this->themes;
        $first = $themes[0];
        $shared = [];

        foreach ($this->families as $name => $family) {
            $shared[] = "--font-{$name}:{$family}";
        }

        $byTheme = array_fill_keys($themes, []);

        foreach (array_merge(...array_values($this->groups)) as $token) {
            if (array_keys($token->values) === [SystemToken::EVERY_THEME]) {
                $shared[] = "--{$token->name}:{$token->plainValue()->get()}";

                continue;
            }

            foreach ($themes as $theme) {
                foreach ($token->valueIn($theme) as $value) {
                    $byTheme[$theme][] = "--{$token->name}:{$value}";
                }
            }
        }

        $css = $this->sharedCss($shared);

        foreach ($byTheme as $theme => $values) {
            if ($values === []) {
                continue;
            }

            $selector = match (true) {
                $theme === SystemToken::EVERY_THEME => ':root',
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
        return array_values(array_filter($this->groups[self::COLOURS] ?? [], self::isSureColour(...)));
    }

    /**
     * The values of one group, such as `radius`; none when the file has no such group.
     *
     * @param  string  $name
     * @return list<SystemToken>
     */
    public function group(string $name): array
    {
        return $this->groups[$name] ?? [];
    }

    /**
     * The fonts it names, by their names.
     *
     * @return array<string, string>
     */
    public function families(): array
    {
        return $this->families;
    }

    /**
     * The styles of text it names, in their order.
     *
     * @return list<SystemTextStyle>
     */
    public function textStyles(): array
    {
        return $this->textStyles;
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
                $isShared = array_keys($token->values) === [SystemToken::EVERY_THEME];

                $values[$group][$token->name] = $isShared ? $token->plainValue()->get() : $token->values;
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
     * The entries with each value that names another entry replaced by that entry's value in the same theme.
     *
     * @param  array<array-key, mixed>  $entries
     * @return array<array-key, mixed>
     */
    private static function followed(array $entries): array
    {
        $named = [];

        foreach ($entries as $entry) {
            if (is_array($entry) && is_string($entry['name'] ?? null)) {
                $named[$entry['name']] = $entry['value'] ?? null;
            }
        }

        foreach ($entries as $at => $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $value = $entry['value'] ?? null;

            // A colour without themes that names one with themes takes its themes, each followed below.
            if (! is_array($value)) {
                $value = self::valueOfName($value, $named);
            }

            if (is_array($value)) {
                foreach ($value as $theme => $text) {
                    $inTheme = Option::fromValue((string) $theme);

                    $value[$theme] = self::valueOfName($text, $named, $inTheme);
                }
            }

            $entries[$at]['value'] = $value;
        }

        return $entries;
    }

    /**
     * The value a text stands for: itself, or that of the colour it names.
     *
     * @param  mixed  $text
     * @param  array<string, mixed>  $named  the value of each entry by its name
     * @param  Option<string>  $theme
     * @return mixed
     */
    private static function valueOfName(mixed $text, array $named, Option $theme = new None()): mixed
    {
        $value = $text;

        for ($followed = 0; $followed < self::REFERENCE_LIMIT; $followed++) {
            if (! is_string($value) || preg_match(self::REFERENCE, $value, $found) !== 1) {
                return $value;
            }

            $next = $named[$found[1]] ?? null;
            $value = self::valueIn($next, $theme);
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed>  $entries
     * @return list<SystemToken>
     */
    private static function tokensOf(array $entries): array
    {
        $tokens = [];

        foreach (array_slice($entries, 0, self::GROUP_LIMIT) as $entry) {
            $named = is_array($entry) ? $entry['name'] ?? null : null;

            $name = Option::fromValue($named)
                ->filter(static fn (mixed $given): bool => is_string($given) && preg_match(self::NAME, $given) === 1);

            $values = self::valuesOfEntry($entry);

            if ($name->isDefined() && $values !== []) {
                $usage = Option::when(is_string($entry['usage'] ?? null), static fn () => Str::limit($entry['usage'], self::VALUE_LIMIT));

                $tokens[] = new SystemToken($name->get(), $values, $usage);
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

        if (! is_array($value)) {
            if (self::isValue($value)) {
                return [SystemToken::EVERY_THEME => (string) $value];
            }

            return [];
        }

        foreach ($value as $theme => $text) {
            $named = Option::fromValue((string) $theme);
            $isName = $named->isEmpty() || preg_match(self::NAME, (string) $theme) === 1;

            if ($isName && self::isValue($text)) {
                $values[$named->getOrElse(SystemToken::EVERY_THEME)] = (string) $text;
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

    /**
     * The tokens of the file; empty when it is too large or holds no object or list.
     *
     * @param  string  $json
     * @return array<array-key, mixed>
     */
    private static function decodedTokens(string $json): array
    {
        if (strlen($json) > self::BYTE_LIMIT) {
            return [];
        }

        $tokens = json_decode($json, true, 32);

        if (! is_array($tokens)) {
            return [];
        }

        return $tokens;
    }

    /**
     * The entries with their references followed for colours.
     *
     * @param  mixed  $group
     * @param  array<array-key, mixed>  $entries
     * @return array<array-key, mixed>
     */
    private static function followedEntries(mixed $group, array $entries): array
    {
        if ($group !== self::COLOURS) {
            return $entries;
        }

        return self::followed($entries);
    }

    /**
     * The rule that holds the shared values.
     *
     * @param  list<string>  $shared
     * @return list<string>
     */
    private function sharedCss(array $shared): array
    {
        if ($shared === []) {
            return [];
        }

        return [':root{'.implode(';', $shared).'}'];
    }

    /**
     * The value of a token in the theme, or its whole value without a theme.
     *
     * @param  mixed  $next
     * @param  Option<string>  $theme
     * @return mixed
     */
    private static function valueIn(mixed $next, Option $theme = new None()): mixed
    {
        if (! is_array($next) || $theme->isEmpty()) {
            return $next;
        }

        return $next[$theme->get()] ?? array_first($next);
    }

    /**
     * The values the entry gives.
     *
     * @param  mixed  $entry
     * @return array<string, string>
     */
    private static function valuesOfEntry(mixed $entry): array
    {
        if (! is_array($entry)) {
            return [];
        }

        return self::valuesOf($entry['value'] ?? null);
    }

    /**
     * Whether every value of the token is written as a colour.
     */
    private static function isSureColour(SystemToken $token): bool
    {
        return array_all($token->values, self::isColour(...));
    }

    /**
     * Whether the value is written as a colour.
     */
    private static function isColour(string $value): bool
    {
        return preg_match(self::COLOUR, $value) === 1;
    }
}
