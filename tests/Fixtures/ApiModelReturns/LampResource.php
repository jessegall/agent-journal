<?php

declare(strict_types=1);

namespace Tests\Fixtures\ApiModelReturns;

use App\Engine\Data\JournalResource;

/**
 * A lamp as it is sent out.
 */
final class LampResource extends JournalResource
{
    public function __construct(public readonly string $id) {}
}
