<?php

declare(strict_types=1);

namespace Domain\Notifications\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Notifications\Enums\NotificationStatus;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A notification as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class NotificationResource extends JournalResource implements ActionNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $text,
        public readonly string $recipient,
        public readonly NotificationStatus $status,
    ) {}

    /**
     * The notice that says where the notification now stands.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('notifications.resource.action_notice', [
            'number' => $this->number,
            'label' => $this->status->label(),
        ]);
    }
}
