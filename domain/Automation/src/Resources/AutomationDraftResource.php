<?php

declare(strict_types=1);

namespace Domain\Automation\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Contracts\ApiRecord;
use App\Http\Pages\Contracts\CreatedAddress;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A draft of an automation as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AutomationDraftResource extends JournalResource implements ApiRecord, CreatedAddress
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $place
     * @param  array<string, mixed>  $fields
     * @param  int  $version
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $place,
        #[RawData('a draft as it was filled in')]
        public readonly array $fields,
        public readonly int $version,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('automation_drafts.show', $this->id);
    }
}
