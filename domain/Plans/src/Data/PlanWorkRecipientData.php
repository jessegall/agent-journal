<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Support\Assign\AssigneeName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An eligible worker a dispatcher may choose: its type, id and name.
 *
 * @deprecated
 */
#[TypeScript]
final class PlanWorkRecipientData extends Data
{
    public function __construct(
        public readonly string $type,
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
    ) {}

    public static function fromAssigneeName(AssigneeName $name): self
    {
        return self::from(['type' => $name->assignee->type, 'id' => $name->assignee->id, 'name' => $name->name]);
    }
}
