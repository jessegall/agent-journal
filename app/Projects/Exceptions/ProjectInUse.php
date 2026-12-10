<?php

declare(strict_types=1);

namespace App\Projects\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A project change refused because agents still work in the project: it names each of them.
 *
 * @deprecated
 */
final class ProjectInUse extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    /**
     * @param  list<string>  $agentNames
     */
    private function __construct(public readonly string $projectId, public readonly array $agentNames)
    {
        parent::__construct('End the project work and try again. Agents working in it: '.implode(', ', $agentNames));
    }

    /**
     * @param  list<string>  $names
     */
    public static function forAgents(string $projectId, array $names): self
    {
        return new self($projectId, $names);
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Unavailable;
    }

    protected function status(): int
    {
        return 422;
    }
}
