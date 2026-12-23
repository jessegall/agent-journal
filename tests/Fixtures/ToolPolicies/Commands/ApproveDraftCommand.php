<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Commands;

final readonly class ApproveDraftCommand
{
    public function __construct(
        public string $draftId,
    ) {}
}
