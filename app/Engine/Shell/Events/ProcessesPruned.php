<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * The oldest ended processes were deleted. No page reads its processes again for it, as each of them ended long ago.
 */
final readonly class ProcessesPruned implements BusMessage
{
    /**
     * @param  list<string>  $processIds
     */
    public function __construct(public array $processIds) {}
}
