<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Toolkits\Data\ArchiveFileData;
use Domain\Toolkits\Enums\ArchiveStatus;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A release archive as other code reads it.
 */
#[Generated('resource-shapes')]
final class ToolkitArchiveResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $url
     * @param  string  $sha256
     * @param  string  $platform
     * @param  list<ArchiveFileData>  $programs
     * @param  ArchiveStatus  $status
     * @param  Option<string>  $problem
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $url,
        public readonly string $sha256,
        public readonly string $platform,
        #[DataCollectionOf(ArchiveFileData::class)]
        public readonly array $programs,
        public readonly ArchiveStatus $status,
        public readonly Option $problem,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}

    /**
     * What saving it did.
     */
    #[Override]
    public function actionNotice(): string
    {
        return trans_choice('toolkits.archive.saved', count($this->programs));
    }
}
