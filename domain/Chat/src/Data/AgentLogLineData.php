<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Sessions\Data\TurnFailure;
use Domain\Chat\Enums\AgentLogLineType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of an agent's technical log: when, what happened, quiet detail, for a failure its reason in plain words
 * and the evidence behind it, with secrets masked, and for a waiting retry when it runs.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentLogLineData extends Data
{
    /**
     * @param  string|null  $retryAt  When a waiting retry runs, so the chat counts down to it; none for any other line.
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $at,
        public readonly AgentLogLineType $type,
        public readonly string $title,
        public readonly string $detail,
        public readonly bool $isFailure,
        public readonly string|null $reason = null,
        public readonly string|null $evidence = null,
        public readonly string|null $retryAt = null,
    ) {}

    /**
     * The line of the turn's failure: when, the failure in plain words, and the reason its provider, driver or the
     * journal gave.
     */
    public static function ofFailedTurn(string $turnId, TurnFailure $failure): self
    {
        $type = AgentLogLineType::TurnFailed;
        $title = $type->title();
        $label = $failure->category->label();

        return new self($turnId, $failure->failedAt, $type, $title, $label, $type->isFailure(), $failure->reason);
    }
}
