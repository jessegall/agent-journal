<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Drivers\Exceptions\UnsupportedHook;
use App\Deprecated\Drivers\Hooks\Contracts\HookResponder;
use App\Deprecated\Drivers\Hooks\Enums\RewriteSupport;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\HookReply;

/**
 * What the journal's contract with one driver covers: the reply schema it was written against, the hooks it maps and
 * how it takes a rewrite.
 *
 * @deprecated
 */
final readonly class DriverCapability implements HookResponder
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
    public function finalReply(HookReply $reply, AgentStack $stackBefore): HookReply
    {
        if ($this->canSendReply($reply)) {
            return $reply;
        }

        $agentText = AgentText::of('core.drivers.rewrite_refused', ['line' => $reply->decision->replacementLine()]);
        $deny = StateReplyDecision::deny($agentText);

        return $reply->replacedBy($deny, $stackBefore);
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

    private function canSendReply(HookReply $reply): bool
    {
        return $this->rewrites->canRewrite() || ! $reply->isRewrite();
    }
}
