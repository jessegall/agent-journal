<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The request the owner saw and allows: the code its terminal shows.
 */
final class AllowTerminalChatContinuationData extends JournalData
{
    public function __construct(
        #[Max(16)]
        public readonly string $continueCode,
    ) {}
}
