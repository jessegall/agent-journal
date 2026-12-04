<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * An agent's page asked for a list of records that no switched-on domain offers.
 */
final class AgentRecordListMissing extends RuntimeException implements CodedRefusal
{
    use RendersRefusal;

    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function forKey(string $key): self
    {
        return new self("No list called {$key} is offered for agents.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RecordUnavailable;
    }

    protected function status(): int
    {
        return 404;
    }
}
