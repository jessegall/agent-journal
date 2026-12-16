<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Toolkits\Enums\ArchiveStatus;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A release archive as other code reads it.
 */
final class ToolkitArchiveResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  ArchiveStatus  $status
     * @param  list<array<string, string>>  $programs
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly ArchiveStatus $status,
        public readonly array $programs,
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
