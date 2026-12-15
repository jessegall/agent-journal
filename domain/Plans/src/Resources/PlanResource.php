<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Plans\Enums\PlanStatus;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A plan as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class PlanResource extends JournalResource implements ActionNotice, CreatedAddress, CreatedNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $brief,
        public readonly PlanStatus $status,
    ) {}

    /**
     * The notice that says where the plan now stands.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('plans.resource.action_notice', ['number' => $this->number, 'label' => $this->status->label()]);
    }

    /**
     * What the user reads once the plan is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('plans.resource.created_notice', ['number' => $this->number]);
    }

    /**
     * The plan's own page, which opens once the plan is created.
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('plans.show', $this->id);
    }
}
