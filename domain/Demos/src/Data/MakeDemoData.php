<?php

declare(strict_types=1);

namespace Domain\Demos\Data;

use App\Engine\Data\JournalData;
use Domain\Demos\Enums\DemoDataChoice;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What a demo is made of.
 */
final class MakeDemoData extends JournalData
{
    public function __construct(
        #[Regex('/\A(?:[a-f0-9]{40}|[a-f0-9]{64})\z/')]
        public readonly string $commit,
        #[Max(80)]
        public readonly string $name,
        #[Max(200)]
        public readonly string $file,
        #[Regex('/\A[a-z0-9][a-z0-9_-]{0,62}\z/')]
        public readonly string $service,
        #[Between(1, 65535)]
        public readonly int $port,
        public readonly DemoDataChoice $data = DemoDataChoice::Fresh,
    ) {}
}
