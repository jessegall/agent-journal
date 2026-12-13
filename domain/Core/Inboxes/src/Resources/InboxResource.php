<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An inbox as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class InboxResource extends JournalResource implements ActionNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
    ) {}

    /**
     * The notice that says the inbox is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('inboxes.inbox_resource.action_notice', ['label' => $this->label]);
    }
}
