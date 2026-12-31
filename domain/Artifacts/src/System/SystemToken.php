<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One value of a design system by its name, in each theme it differs in.
 */
final readonly class SystemToken
{
    /**
     * The key a value every theme has stands under; no theme may be named so.
     */
    public const string EVERY_THEME = '*';

    /**
     * @param  string  $name
     * @param  array<string, string>  $values  the value of each theme, or one under EVERY_THEME
     * @param  Option<string>  $usage
     */
    public function __construct(public string $name, public array $values, public Option $usage = new None()) {}

    /**
     * The value in the theme, or the one every theme has; none when it has neither.
     *
     * @param  string  $theme
     * @return Option<string>
     */
    public function valueIn(string $theme): Option
    {
        return Option::fromValue($this->values[$theme] ?? $this->values[self::EVERY_THEME] ?? null);
    }

    /**
     * The value every theme has.
     *
     * @return Option<string>
     */
    public function plainValue(): Option
    {
        return $this->valueIn(self::EVERY_THEME);
    }
}
