<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A catalogue entry as it is sent out: who it is, its version and a short summary, never its definition.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitEntryResource extends JournalResource implements CreatedAddress, CreatedNotice
{
    public function __construct(
        public readonly string $id,
        public readonly string $key,
        public readonly EntryType $type,
        public readonly EntryOrigin $origin,
        public readonly string $name,
        public readonly int $version,
    ) {}

    #[Override]
    public function createdNotice(): string
    {
        return __('toolkits.resource.created_notice', ['name' => $this->name]);
    }

    /**
     * The entry's own page, which opens once the entry is created.
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('toolkits.show', $this->id);
    }
}
