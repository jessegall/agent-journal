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
     * The name a value every theme has stands under.
     */
    private const string EVERY_THEME = '';

    /**
     * @param  string  $name
     * @param  array<string, string>  $values  the value of each theme, or one under an empty name
     * @param  Option<string>  $usage
     */
    public function __construct(public string $name, public array $values, public Option $usage = new None()) {}

    /**
     * The value in the theme, or the one every theme has; an empty text when it has none there.
     */
    public function valueIn(string $theme): string
    {
        return $this->values[$theme] ?? $this->values[self::EVERY_THEME] ?? '';
    }

    /**
     * The value every theme has; an empty text when it has none.
     */
    public function plainValue(): string
    {
        return $this->valueIn(self::EVERY_THEME);
    }
}
