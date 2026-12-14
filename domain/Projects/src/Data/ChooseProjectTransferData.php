<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * One file of a transfer's preview, and whether the owner moves it or leaves it out.
 */
final class ChooseProjectTransferData extends JournalData
{
    public function __construct(
        #[Filled]
        public readonly string $path,
        public readonly bool $isChosen,
    ) {}
}
