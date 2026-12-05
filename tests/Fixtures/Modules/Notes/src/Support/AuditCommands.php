<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Support;

use App\Bus\CommandCall;
use App\Bus\CommandName;
use App\Bus\Contracts\CommandMiddleware;
use Closure;
use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;

/**
 * Writes an audit row for each command it watches inside the command's transaction, and adds its own line to the step log.
 */
abstract readonly class AuditCommands implements CommandMiddleware
{
    public function __construct(private CommandStepLog $steps) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $this->steps->add($this->stepLine());
        NoteCommandRecord::record('audit '.CommandName::of($call->name()));

        return $next($call);
    }

    /**
     * The line the step log records for each command this middleware audits.
     */
    abstract protected function stepLine(): string;
}
