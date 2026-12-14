<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An issue was created in a connected workspace.
 */
final readonly class IssueCreated implements BusMessage
{
    public function __construct(public string $issueId, public string $title) {}
}
