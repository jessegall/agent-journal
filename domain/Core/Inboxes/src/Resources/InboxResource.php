<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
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
    public function actionNotice(): string
    {
        return "{$this->label} saved.";
    }

    /**
     * The notice that says the inbox is gone.
     */
    public function deletedNotice(): string
    {
        return "{$this->label} deleted.";
    }
}
