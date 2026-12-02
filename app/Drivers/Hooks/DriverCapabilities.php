<?php

declare(strict_types=1);

namespace App\Drivers\Hooks;

use App\Agents\Data\AgentText;
use App\Drivers\Hooks\Contracts\HookDecider;
use App\Drivers\Hooks\Enums\RewriteSupport;
use App\Exceptions\UnsupportedHook;
use App\States\AgentStack;
use App\States\HookAnswer;
use App\Support\Decisions\Decision;

/**
 * What the journal's contract with one driver covers: the reply schema it was written against, the hooks it maps and
 * how it takes a rewrite. The evidence that a driver version was tested is in docs/hooks/driver-capabilities.md.
 */
final readonly class DriverCapabilities implements HookDecider
{
    /**
     * @param  list<string>  $hookMethods  the hook methods this adapter maps, such as onShellCommandRequested and onStopRequested
     * @param  bool  $reportsActualModel  whether the driver tells which model actually ran; no pinned build does
     */
    public function __construct(
        public string $driver,
        public string $schemaContract,
        public array $hookMethods,
        public RewriteSupport $rewrites,
        public bool $reportsActualModel = false,
    ) {}

    /**
     * The final answer as this driver can take it: a rewrite it cannot take becomes a refusal on the stack from before
     * the walk.
     */
    public function finalAnswer(HookAnswer $answer, AgentStack $stackBefore): HookAnswer
    {
        if ($this->rewrites->canRewrite() || ! $answer->isRewrite()) {
            return $answer;
        }

        return $answer->replacedBy($this, Decision::deny(AgentText::of(
            'core.drivers.rewrite_refused',
            ['line' => $answer->decision->replacementLine()],
        )), $stackBefore);
    }

    public function supports(string $hookMethod): bool
    {
        return in_array($hookMethod, $this->hookMethods, true);
    }

    public function assertSupports(string $hookMethod): void
    {
        if (! $this->supports($hookMethod)) {
            throw UnsupportedHook::for($this->driver, $hookMethod);
        }
    }
}
