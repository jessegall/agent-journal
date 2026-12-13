<?php

declare(strict_types=1);

namespace Domain\Comments\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A comment as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class CommentResource extends JournalResource implements ActionNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly string $record,
    ) {}

    /**
     * The notice that says the comment is added.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('comments.resource.action_notice', ['number' => $this->number]);
    }
}
