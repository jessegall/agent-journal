<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Data;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A lent book on its way from the shelf to the desk.
 */
#[TypeScript]
final class BookCarryData extends JournalData
{
    /**
     * How long the walk takes, in seconds.
     */
    private const int WALK_SECONDS = 20;

    /**
     * Half a second ahead of a delivery, plus the second a stored time may have lost.
     */
    private const int START_AFTER_MILLISECONDS = 1500;

    /**
     * The format of a time with its milliseconds.
     */
    private const string TIME_FORMAT = 'Y-m-d\TH:i:s.vP';

    public function __construct(
        #[Ulid]
        public readonly string $loanId,
        public readonly string $title,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: self::TIME_FORMAT)]
        public readonly CarbonImmutable $startsAt,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: self::TIME_FORMAT)]
        public readonly CarbonImmutable $endsAt,
    ) {}

    /**
     * The walk of the loan, which starts as the book is lent.
     */
    public static function fromLoan(Loan $loan): self
    {
        $startsAt = $loan->created_at->toImmutable()->addMilliseconds(self::START_AFTER_MILLISECONDS);

        return new self($loan->id, $loan->title, $startsAt, $startsAt->addSeconds(self::WALK_SECONDS));
    }
}
