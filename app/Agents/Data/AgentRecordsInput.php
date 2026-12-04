<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Support\NumberedPage;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which agent's list a tab reads, the words searched for and the page asked for.
 */
#[TypeScript]
final class AgentRecordsInput extends Data
{
    public const int PAGE_SIZE = 25;

    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        #[Max(64)]
        public readonly string $list,
        #[Max(200)]
        public readonly string $search = '',
        #[Min(1)]
        public readonly int $page = 1,
    ) {}

    public function numberedPage(): NumberedPage
    {
        return new NumberedPage($this->page, self::PAGE_SIZE);
    }
}
