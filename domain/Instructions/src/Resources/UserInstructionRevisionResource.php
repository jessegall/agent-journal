<?php

declare(strict_types=1);

namespace Domain\Instructions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Instructions\Models\UserInstruction;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One saved version of an instruction as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class UserInstructionRevisionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $userInstructionId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  string  $body
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<UserInstructionResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $userInstructionId,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $body,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(UserInstruction::class)]
        public readonly Option $root,
    ) {}
}
