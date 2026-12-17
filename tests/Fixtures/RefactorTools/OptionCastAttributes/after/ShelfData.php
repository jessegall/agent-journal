<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionCastAttributes;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

final class ShelfData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly Option $label,
        #[Hidden]
        public readonly Option $room,
        #[WithCastAndTransformer(OptionCast::class, ShelfLayoutData::class)]
        public readonly Option $layout,
    ) {}
}
