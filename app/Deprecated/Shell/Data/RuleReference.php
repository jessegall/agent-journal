<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Shell\Data\RuleScope;
use App\Deprecated\Shell\Data\ShellRule;

/**
 * Names one exact rule revision of one owner, as a project replacement must.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class RuleReference extends Data
{
    public function __construct(
        public readonly RuleScope $scope,
        #[Ulid]
        public readonly string $id,
        public readonly int $revision,
    ) {}

    public function label(): string
    {
        return "{$this->scope->name()} {$this->id}@{$this->revision}";
    }

    public function names(ShellRule $rule): bool
    {
        return $rule->scope->isSameOwner($this->scope)
            && $rule->id === $this->id
            && $rule->revision === $this->revision;
    }
}
