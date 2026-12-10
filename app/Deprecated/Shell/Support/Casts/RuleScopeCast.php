<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Support\Casts;

use App\Deprecated\Shell\Data\RuleScope;
use App\Deprecated\Shell\Enums\ScopeType;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A rule's owner in the three columns scope_type, scope_owner and scope_version, so rows are found by their owner.
 *
 * @implements CastsAttributes<RuleScope, RuleScope>
 *
 * @deprecated
 */
final class RuleScopeCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): RuleScope
    {
        $scopeType = ScopeType::from($attributes['scope_type']);

        return RuleScope::stored(
            $scopeType,
            $attributes['scope_owner'],
            $attributes['scope_version'],
        );
    }

    /**
     * @param  RuleScope  $value
     * @param  array<string, mixed>  $attributes
     * @return array<string, string>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        return [
            'scope_type' => $value->type->value,
            'scope_owner' => $value->owner,
            'scope_version' => $value->version,
        ];
    }
}
