<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Agents\Enums\AgentProjectChangeStage;
use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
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

    public static function changedSinceSeen(string $agent): self
    {
        return new self("The project or waiting change for {$agent} changed. Reload the page and choose again.");
    }

    public static function switching(string $agent): self
    {
        return new self("{$agent} is switching drivers. Change its project after the switch ends.", RefusalCode::Busy);
    }

    public static function unchanged(string $agent): self
    {
        return new self("{$agent} already has that placement.", RefusalCode::InvalidInput);
    }

    public static function withdrawInstead(string $agent): self
    {
        return new self("{$agent} already has that placement. To keep it, withdraw the waiting change.");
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
