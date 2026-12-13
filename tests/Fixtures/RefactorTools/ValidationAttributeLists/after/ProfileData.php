<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ValidationAttributeLists;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;

final class ProfileData extends JournalData
{
    #[Hidden]
    #[Filled, Max(120)]
    public string $mixed = '';

    #[Filled, Max(120)]
    public string $split = '';

    #[Hidden, WithCast(Max::class)]
    public string $withoutChecks = '';

    #[Hidden]
    #[Filled, Max(120)]
    public string $right = '';

    public function __construct(
        #[WithCast(Max::class)]
        #[Filled, Max(80)]
        public string $name = '',
    ) {}
}
