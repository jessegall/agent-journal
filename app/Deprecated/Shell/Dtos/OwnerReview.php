<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Shell\Data\ReaderApproval;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\RequiredWith;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Shell\Dtos\OwnerApproval;

/**
 * An owner's review of a proposal or a rule, as sent: the revisions they read, the reader and proof of a check, the
 * earlier revision to restore, a request id for a retry, and their reason.
 *
 * @deprecated
 */
#[ValidationOnRead]
#[MapInputName(SnakeCaseMapper::class)]
final class OwnerReview extends Dto
{
    public function __construct(
        #[Nullable, Min(0)]
        public readonly int $expectedRevision = 0,
        #[Nullable, Min(0)]
        public readonly int $expectedActiveRevision = 0,
        #[Max(64), RequiredWith('proof')]
        public readonly string|null $readerRevision = null,
        #[Max(64), RequiredWith('reader_revision')]
        public readonly string|null $proof = null,
        #[Nullable, Min(1)]
        public readonly int $fromRevision = 0,
        #[Ulid]
        #[Nullable, Max(255)]
        public readonly string $requestId = '',
        #[Nullable, Max(2000)]
        public readonly string $reason = '',
    ) {}

    public function approval(): OwnerApproval
    {
        $readers = $this->readers();

        return new OwnerApproval($this->expectedRevision, $this->expectedActiveRevision, $readers, $this->reason);
    }

    /**
     * The reader the owner proved, when the review is of a check.
     *
     * @return array{}|array{ReaderApproval}
     */
    private function readers(): array
    {
        if ($this->hasIncompleteReaderProof()) {
            return [];
        }

        return [ReaderApproval::from(['reader_revision_id' => $this->readerRevision, 'proof_id' => $this->proof])];
    }

    /**
     * @phpstan-assert-if-false !=null $this->proof
     * @phpstan-assert-if-false !=null $this->readerRevision
     */
    private function hasIncompleteReaderProof(): bool
    {
        return $this->proof === null || $this->readerRevision === null;
    }
}
