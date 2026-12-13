<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Plans\Enums\PlanStatus;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A plan as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class PlanResource extends JournalResource implements ActionNotice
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
}
