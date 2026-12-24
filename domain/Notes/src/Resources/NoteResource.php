<?php

declare(strict_types=1);

namespace Domain\Notes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A note as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class NoteResource extends JournalResource implements ActionNotice, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $changedByActorId
     * @param  int  $number
     * @param  Option<string>  $projectId
     * @param  string  $title
     * @param  string  $text
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $changedByActorId,
        public readonly int $number,
        public readonly Option $projectId,
        public readonly string $title,
        public readonly string $text,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}

    /**
     * What the user reads once the note is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('notes.resource.created_notice');
    }

    /**
     * What the user reads once the note is changed.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('notes.resource.action_notice');
    }
}
