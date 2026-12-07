<?php

declare(strict_types=1);

namespace App\Bus\Middleware;

use App\Bus\CommandCall;
use App\Bus\CommandNesting;
use App\Bus\Contracts\CommandAdmission;
use App\Bus\Contracts\CommandMiddleware;
use App\States\Engine\Enums\CommandAdmissionStage;
use App\Support\CommandRegistry;
use Closure;

final readonly class CheckJobGrant implements CommandMiddleware
{
    public function __construct(
        private CommandAdmission $admission,
        private CommandNesting $nesting,
        private CommandRegistry $registry,
    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        if ($this->needsNoJobGrantCheck($call)) {
            return $next($call);
        }

        $command = $this->registry->effective($call, CommandAdmissionStage::BeforeMiddleware);
        $this->admission->assess($command)->assertAllowed();

        return $next($call);
    }

    private function needsNoJobGrantCheck(\App\Bus\CommandCall $call): bool
    {
        return $this->nesting->isNested() || ! $this->registry->isApplicationCommand($call->name());
    }
}
