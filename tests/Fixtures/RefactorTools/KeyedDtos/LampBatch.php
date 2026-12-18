<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\KeyedDtos;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * Several orders made at once.
 */
final class LampBatch extends JournalDto
{
    /**
     * @param  list<LampOrder>  $orders
     */
    public function __construct(
        #[DataCollectionOf(LampOrder::class)]
        public readonly array $orders,
    ) {}
}
