<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Shell\Data\ShellRule;
use Spatie\LaravelData\Dto;

/**
 * The rules one installed module declares at one version: they wait for the owner's review as one bundle, and a changed
 * rule changes the bundle's digest, so it waits again.
 *
 * @deprecated
 */
final class RuleBundle extends Dto
{
    /**
     * @param  list<ShellRule>  $rules
     */
    public function __construct(
        public readonly string $module,
        public readonly string $version,
        public readonly array $rules,
    ) {}

    public function digest(): string
    {
        $rules = array_map(fn (ShellRule $rule) => $rule->toArray(), $this->rules);

        return hash('sha256', json_encode($rules, JSON_THROW_ON_ERROR));
    }
}
