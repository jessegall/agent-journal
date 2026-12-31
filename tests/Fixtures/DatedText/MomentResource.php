<?php

declare(strict_types=1);

namespace Tests\Fixtures\DatedText;

use App\Engine\Data\JournalResource;

/**
 * A moment as a text.
 */
final class MomentResource extends JournalResource
{
    public function __construct(public readonly string $at) {}
}
