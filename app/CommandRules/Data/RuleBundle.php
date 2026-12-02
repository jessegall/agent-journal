<?php

declare(strict_types=1);

namespace App\CommandRules\Data;

use Spatie\LaravelData\Dto;

/**
 * The rules one installed module declares at one version: they wait for the owner's review as one bundle, and a changed
 * rule changes the bundle's digest, so it waits again.
 */
final class RuleBundle extends Dto
{
    /**
     * @param  list<CommandRule>  $rules
     */
    public function __construct(
        public readonly string $module,
        public readonly string $version,
        public readonly array $rules,
    ) {}

    public function digest(): string
    {
        $rules = array_map(fn (CommandRule $rule) => $rule->toArray(), $this->rules);

        return hash('sha256', json_encode($rules, JSON_THROW_ON_ERROR));
    }
}
