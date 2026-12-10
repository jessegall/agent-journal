<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Resources\AgentSessionResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One session in an agent's session history: the driver and model it ran, when it started and ended, and why it failed.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentSessionListItemData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $driverLabel,
        public readonly string $model,
        public readonly string $effort,
        public readonly CarbonImmutable|null $startedAt = null,
        public readonly CarbonImmutable|null $endedAt = null,
        public readonly string|null $failure = null,
    ) {}

    public static function fromSession(AgentSessionResource $session, string $driverLabel): self
    {
        return new self(
            $session->id,
            $driverLabel,
            $session->model,
            $session->effort,
            $session->createdAt,
            $session->endedAt,
            $session->turnFailure,
        );
    }
}
