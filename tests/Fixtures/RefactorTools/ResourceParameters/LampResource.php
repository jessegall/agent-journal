<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceParameters;

use App\Engine\Data\JournalResource;

final class LampResource extends JournalResource
{
    public function __construct(public readonly string $roomName) {}
}
