<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Agents\Enums\AgentProjectChangeStage;
use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

final class AgentProjectChangeRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    private function __construct(string $message, private readonly RefusalCode $codeForRefusal = RefusalCode::Conflict)
    {
        parent::__construct($message);
    }

    public static function retired(string $agent): self
    {
        return new self("{$agent} is retired, so its project cannot change.", RefusalCode::StateBlocked);
    }

    public static function notGranted(string $agent): self
    {
        return new self("{$agent} has no access to that project. List the projects it may work in first.", RefusalCode::InvalidInput);
    }

    public static function changedSinceSeen(string $agent): self
    {
        return new self("The project access of {$agent} changed since you looked. Reload it and choose again.");
    }

    public static function switching(string $agent): self
    {
        return new self("{$agent} is switching drivers. Change its project after the switch ends.", RefusalCode::Busy);
    }

    public static function unchanged(string $agent): self
    {
        return new self("{$agent} already has that access to the project.", RefusalCode::InvalidInput);
    }

    public static function terminal(string $agent): self
    {
        return new self(
            "{$agent} runs in a terminal on its host, with the host's own permissions, "
            .'so it has no project access to change.',
            RefusalCode::StateBlocked,
        );
    }

    public static function pending(string $agentId): self
    {
        return new self("Wait for the project change for agent {$agentId} or withdraw it.", RefusalCode::Busy);
    }

    public static function finished(string $changeId, AgentProjectChangeStage $stage): self
    {
        return new self("Project change {$changeId} already ended as {$stage->value}.");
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
