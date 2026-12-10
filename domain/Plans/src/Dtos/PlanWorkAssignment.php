<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use App\Bus\Support\Validation\ValidationOnRead;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssignmentReference;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A plan's work given from its page, as sent: the chosen recipient, and for a reassignment the holder and reference the
 * dispatcher saw, so a newer holder is not overwritten.
 *
 * @deprecated
 */
#[ValidationOnRead]
#[MapInputName(SnakeCaseMapper::class)]
final class PlanWorkAssignment extends Dto
{
    public function __construct(
        #[Required, In('agent', 'user')]
        public readonly string $recipientType,
        #[Ulid]
        #[Required, Max(64)]
        public readonly string $recipientId,
        #[Nullable, Max(64)]
        public readonly string $expectedReference = '',
        #[Nullable, In('agent', 'user')]
        public readonly string $expectedHolderType = '',
        #[Ulid]
        #[Nullable, Max(64)]
        public readonly string $expectedHolderId = '',
    ) {}

    public function recipient(): AssigneeIdentity
    {
        return new AssigneeIdentity($this->recipientType, $this->recipientId);
    }

    /**
     * The holder and reference the dispatcher saw, which a reassignment must still find.
     */
    public function expectedRoot(): AssignmentReference
    {
        $holder = new AssigneeIdentity($this->expectedHolderType, $this->expectedHolderId);

        return new AssignmentReference($this->expectedReference, $holder);
    }
}
