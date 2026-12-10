<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Agents\Models\Agent;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Someone the server lets the viewer send feedback on this document to, in this environment.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentRecipientData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
    ) {}

    public static function recipientOf(Agent $agent): self
    {
        $resource = $agent->asResource();

        return new self($resource->id, $resource->name);
    }
}
