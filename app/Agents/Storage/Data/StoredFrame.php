<?php

declare(strict_types=1);

namespace App\Agents\Storage\Data;

use App\States\Engine\Enums\NoSubject;
use App\States\References\SubjectReference;
use App\Support\Storage\FrameRecord;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * One frame as it is written in the frames column; a frame about no subject stores a null subject. Every frame stores
 * the time it entered the stack.
 *
 * @deprecated
 */
final class StoredFrame extends Data
{
    /**
     * The entry time to the microsecond with its offset, so a restored frame keeps exactly the time it entered with.
     */
    public const string TIME_FORMAT = 'Y-m-d\\TH:i:s.uP';

    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $typeKey,
        public readonly int $schemaVersion,
        public readonly bool $isBottom,
        public readonly StoredSubject|null $subject,
        #[WithCast(DateTimeInterfaceCast::class, format: self::TIME_FORMAT)]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: self::TIME_FORMAT)]
        public readonly CarbonImmutable $enteredAt,
        public readonly array $values = [],
    ) {}

    public static function fromFrameRecord(FrameRecord $record): self
    {
        $subject = $record->subject;

        $storedSubject = self::storedSubject($subject);

        return new self(
            $record->id,
            $record->typeKey,
            $record->schemaVersion,
            $record->isBottom,
            $storedSubject,
            $record->enteredAt,
            $record->values,
        );
    }

    public function toRecord(): FrameRecord
    {
        $subject = $this->subject?->toReference() ?? NoSubject::None;

        return new FrameRecord(
            $this->id,
            $this->typeKey,
            $subject,
            $this->isBottom,
            $this->schemaVersion,
            $this->enteredAt,
            $this->values,
        );
    }

    private static function storedSubject(NoSubject|SubjectReference $subject): StoredSubject|null
    {
        if ($subject === NoSubject::None) {
            return null;
        }

        return StoredSubject::from($subject);
    }
}
