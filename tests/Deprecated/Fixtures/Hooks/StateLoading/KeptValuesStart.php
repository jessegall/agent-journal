<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StateLoading;

use App\Deprecated\States\Contracts\StartPayload;
use Tests\Fixtures\Web\Types\BookcaseStatus;

/**
 * What a kept-values state starts from: one value of every kind a state may keep.
 */
final readonly class KeptValuesStart implements StartPayload
{
    /**
     * @param  list<string>  $names
     */
    public function __construct(
        public string $subject,
        public int $number,
        public BookcaseStatus $bookcase,
        public array $names,
    ) {}
}
