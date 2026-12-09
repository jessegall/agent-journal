<?php

declare(strict_types=1);

namespace App\Console\Concerns;

use Illuminate\Console\Command;

/**
 * Reads the --body and --conditions options and the audience flags a skill write takes.
 *
 * @mixin Command
 */
trait ParsesAudienceOptions
{
    /**
     * The --body option: the Markdown body, or - for standard input; none when the command was given no body.
     */
    private function bodyOption(): string|null
    {
        return $this->textOption('body');
    }

    /**
     * The --conditions option as JSON; none when the command was given none.
     */
    private function conditionsOption(): string|null
    {
        return $this->textOption('conditions');
    }

    /**
     * The text of the named option; none when the command was not given it.
     */
    private function textOption(string $name): string|null
    {
        $value = $this->option($name);
        $isText = is_string($value);

        if (! $isText) {
            return null;
        }

        return $value;
    }

    /**
     * Each audience flag's values, by the condition type it names.
     *
     * @return array<string, list<string>>
     */
    private function audience(): array
    {
        $optionsByType = [
            'profiles' => 'profile',
            'profile-bases' => 'base',
            'drivers' => 'driver',
            'providers' => 'provider',
            'abilities' => 'ability',
        ];

        return array_map(fn (string $option) => $this->optionValues($option), $optionsByType);
    }

    /**
     * @return list<string>
     */
    private function optionValues(string $option): array
    {
        return array_values(array_map(strval(...), (array) $this->option($option)));
    }

    private function hasAudienceOptions(): bool
    {
        return $this->conditionsOption() !== null
            || array_filter($this->audience()) !== [];
    }
}
