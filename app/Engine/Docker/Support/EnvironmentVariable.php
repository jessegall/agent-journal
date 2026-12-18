<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use SensitiveParameter;

/**
 * One variable a container finds in its environment: its name and its value, or no value to leave it unset.
 */
final readonly class EnvironmentVariable
{
    /**
     * @param  string  $name
     * @param  Option<string>  $value
     */
    public function __construct(
        public string $name,
        #[SensitiveParameter]
        public Option $value = new None(),
    ) {}

    /**
     * The same variable with another value.
     */
    public function withValue(#[SensitiveParameter] string $value): self
    {
        return clone ($this, ['value' => new Some($value)]);
    }

    /**
     * The variable as Docker's API takes it: NAME=value, or NAME alone when it has no value.
     */
    public function entry(): string
    {
        return $this->value->map($this->entryWith(...))->getOrElse($this->name);
    }

    /**
     * The entry of the variable with the value.
     */
    private function entryWith(string $value): string
    {
        return "{$this->name}={$value}";
    }
}
