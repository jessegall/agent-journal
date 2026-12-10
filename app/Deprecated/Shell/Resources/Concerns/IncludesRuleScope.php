<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Resources\Concerns;

use Spatie\LaravelData\Attributes\Computed;

/**
 * @deprecated
 */
trait IncludesRuleScope
{
    #[Computed]
    public string $scopeType {
        get => $this->scope->type->value;
    }

    #[Computed]
    public string $scopeOwner {
        get => $this->scope->owner;
    }

    #[Computed]
    public string $scopeVersion {
        get => $this->scope->version;
    }
}
