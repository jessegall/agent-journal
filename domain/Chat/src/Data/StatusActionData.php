<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\StatusActionType;
use Domain\Chat\Support\StatusAction;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One action an agent's status offers now: its type, which the page maps to a route or dialog, and its button's words.
 *
 * @method static static from(StatusAction|array<string, mixed> $action)
 *
 * @deprecated
 */
#[TypeScript]
final class StatusActionData extends Data
{
    public function __construct(
        public readonly StatusActionType $type,
        public readonly string $label,
    ) {}
}
