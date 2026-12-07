<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Support\Assign\Data\AssignmentData;
use Domain\Plans\Data\Concerns\IncludesTaskCounts;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One plan card, with its task counts, whether a started plan has no unfinished task left (Ready to
 * finish; FinishPlan decides when asked), and the start when the server offers it. The id travels as a decimal string so a
 * bigint keeps its precision.
 *
 * @method static static from(PlanCard|array<string, mixed> $payload)
 * @method static array<int, static> collect(list<PlanCard> $cards)
 */
#[TypeScript]
final class PlanCardData extends Data
{
    use IncludesTaskCounts;

    #[Computed, Ulid]
    public string $id {
        get => $this->card->id;
    }

    #[Computed]
    public string $number {
        get => (string) $this->card->number;
    }

    #[Computed]
    public string $title {
        get => $this->card->title;
    }

    #[Computed]
    public PlanType $type {
        get => $this->card->type;
    }

    #[Computed]
    public PlanStatus $status {
        get => $this->card->status;
    }

    #[Computed]
    public bool $isFocused {
        get => $this->card->isFocused;
    }

    #[Computed, Hidden]
    public PlanProgress $progress {
        get => $this->card->progress;
    }

    public function __construct(
        #[Hidden]
        public readonly PlanCard $card,
        public readonly bool $isReadyToFinish,
        public readonly string|Optional $phase = new Optional(),
        public readonly AssignmentData|Optional $holder = new Optional(),
        public readonly StartPlanData|Optional $start = new Optional(),
    ) {}

    /**
     * The card as the browser gets it; a plan without phases has no phase key, a plan nobody holds no holder key and
     * a plan that may not start now no start key.
     */
    public static function fromPlanCard(PlanCard $card): self
    {
        $payloads = array_filter([
            'card' => $card,
            'isReadyToFinish' => $card->status === PlanStatus::Started && $card->progress->unfinished() === 0,
            'phase' => $card->currentPhase === null ? null : (string) $card->currentPhase,
            'holder' => $card->holder->map(AssignmentData::ofHolder(...))->getOrElse(null),
            'start' => self::start($card),
        ], fn (mixed $fieldValue) => $fieldValue !== null);

        return self::from($payloads);
    }

    private static function start(PlanCard $card): StartPlanData|null
    {
        if (! self::canStartPlan($card)) {
            return null;
        }

        return StartPlanData::from(['planId' => (string) $card->id, 'planNumber' => (string) $card->number]);
    }

    private static function canStartPlan(\Domain\Plans\Dtos\PlanCard $card): bool
    {
        return (bool) ($card->canStart);
    }
}
