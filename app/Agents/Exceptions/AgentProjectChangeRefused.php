<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * An agent's folder cannot change now.
 */
final class AgentProjectChangeRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    private function __construct(string $message, private readonly RefusalCode $codeForRefusal = RefusalCode::Conflict)
    {
        parent::__construct($message);
    }

    public static function mainNotAmong(string $projectId): self
    {
        return new self("The main project {$projectId} is not one of the agent's projects.", RefusalCode::InvalidInput);
    }

    public static function namedTwice(string $projectId): self
    {
        return new self("The project {$projectId} is chosen twice.", RefusalCode::InvalidInput);
    }

    public static function terminalFolderIsFixed(): self
    {
        return new self('This agent runs in a terminal on a host machine. Its folder cannot be changed here.');
    }

    public function refusalCode(): RefusalCode
    {
        return $this->codeForRefusal;
    }

    protected function status(): int
    {
        return 409;
    }
}
