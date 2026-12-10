<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Assign\Data;

use App\Deprecated\Support\Assign\AssignmentHolder;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who holds a record, as the browser shows it: a user or an agent by id and name, and the assignment reference a
 * deliberate change must name. Ids travel as decimal strings so a bigint keeps its precision.
 *
 * @deprecated
 */
#[TypeScript]
final class AssignmentData extends Data
{
    public function __construct(
        public readonly string $type,
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $reference,
    ) {}

    public static function ofHolder(AssignmentHolder $holder): self
    {
        return self::from([
            'type' => $holder->holder()->type,
            'id' => (string) $holder->holder()->id,
            'name' => $holder->name,
            'reference' => (string) $holder->reference()->id,
        ]);
    }

    /**
     * The holder as one line of text: its type, id and name.
     */
    public function label(): string
    {
        return "{$this->type} {$this->id} {$this->name}";
    }
}
