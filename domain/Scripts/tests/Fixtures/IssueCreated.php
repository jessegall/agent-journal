<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An issue was created in a connected workspace.
 */
final readonly class IssueCreated implements BusMessage
{
    public function __construct(public string $issueId, public string $title) {}
}
