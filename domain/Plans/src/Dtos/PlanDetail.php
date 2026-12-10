<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesCreator;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One plan as its read gives it: number, title, type, state, revision and creator, its progress and current phase as
 * every plan list counts them, and its phases with at most 50 task references from the offset, with the offset to
 * read on from when there are more. The brief and notes come only in the context view.
 *
 * @deprecated
 */
final class PlanDetail extends Dto
{
    use IncludesCreator;

    #[Computed, Ulid]
    public string $id {
        get => $this->card->id;
    }

    #[Computed]
    public int $number {
        get => $this->card->number;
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
    public PlanProgress $progress {
        get => $this->card->progress;
    }

    #[Computed]
    public int|null $currentPhase {
        get => $this->card->currentPhase;
    }

    /**
     * @param  list<PhaseDetail>  $phases
     */
    public function __construct(
        #[Hidden]
        public readonly PlanCard $card,
        public readonly int $revision,
        #[Hidden]
        public readonly ActorReference $creator,
        public readonly array $phases,
        public readonly int|null $nextTaskOffset = null,
        public readonly string|null $brief = null,
        public readonly string|null $finishNote = null,
        public readonly string|null $cancelReason = null,
    ) {}
}
