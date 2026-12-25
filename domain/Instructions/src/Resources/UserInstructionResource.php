<?php

declare(strict_types=1);

namespace Domain\Instructions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\CreatedAddress;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Models\UserInstructionRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A piece of instructions a user wrote, as the journal sends it out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class UserInstructionResource extends JournalResource implements CreatedAddress
{
    /**
     * @param  string  $id
     * @param  Option<string>  $textActorId
     * @param  Option<string>  $drafterId
     * @param  Option<string>  $changedInstructionId
     * @param  int  $number
     * @param  InstructionStatus  $status
     * @param  string  $name
     * @param  string  $body
     * @param  Option<string>  $textDigest
     * @param  bool  $isEnabled
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $textVersion
     * @param  float  $position
     * @param  Collection<int, UserInstructionRevisionResource>  $revisions
     * @param  Option<UserInstructionResource>  $changedInstruction
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $textActorId,
        public readonly Option $drafterId,
        public readonly Option $changedInstructionId,
        public readonly int $number,
        public readonly InstructionStatus $status,
        public readonly string $name,
        public readonly string $body,
        public readonly Option $textDigest,
        public readonly bool $isEnabled,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $textVersion,
        public readonly float $position,
        #[RelatedResourceOf(UserInstructionRevision::class)]
        #[DataCollectionOf(UserInstructionRevisionResource::class)]
        public readonly Collection $revisions,
        #[RelatedResourceOf(UserInstruction::class)]
        public readonly Option $changedInstruction,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('instructions.show', $this->id);
    }
}
