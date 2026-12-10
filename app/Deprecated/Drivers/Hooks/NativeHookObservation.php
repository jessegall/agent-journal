<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks;

use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\RunningToolChange;
use App\Deprecated\Drivers\Hooks\Contracts\HookResponder;
use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Drivers\Hooks\Enums\ContextStartType;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Inputs\Contracts\HookHandler;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * An accepted native arrival whose existing driver reply does not need a decision.
 *
 * @deprecated
 */
final readonly class NativeHookObservation implements HookInput, HookResponder
{
    public const string TRIGGER = 'NativeHookObserved';

    /**
     * @param  array<string, mixed>|Optional  $arguments
     * @param  array<string, mixed>|string|Optional|null  $response
     */
    public function __construct(
        private HookIdentity $hook,
        public string $protocol,
        public string $event,
        public string|Optional|null $toolUseId,
        public string|Optional $tool,
        public array|Optional $arguments,
        public array|string|Optional|null $response,
        public string|Optional $error,
        public string|Optional $prompt,
        public string|Optional $source,
        public string|Optional $reason,
    ) {}

    public static function fromPayload(string $protocol, HookIdentity $hook, HookPayload $payload): self
    {
        return new self(
            $hook,
            $protocol,
            $payload->hookEventName,
            $payload->toolUseId,
            $payload->toolName,
            $payload->toolInput,
            $payload->toolResponse,
            $payload->error,
            $payload->prompt,
            $payload->source,
            $payload->reason,
        );
    }

    public function identity(): HookIdentity
    {
        return $this->hook;
    }

    public function methodName(): string
    {
        return 'on'.self::TRIGGER;
    }

    public function accepts(ReplyType $type): bool
    {
        return $type->fitsEveryHook();
    }

    public function replyBy(HookHandler $state): StateReplyDecision
    {
        return StateReplyDecision::delegate();
    }

    public function leavesAgentIdle(ReplyType $type): bool
    {
        return false;
    }

    /**
     * @return Option<ContextStartType>
     */
    public function contextStart(): Option
    {
        return None::create();
    }

    public function finishedTool(): Option
    {
        return None::create();
    }

    /**
     * @return Option<RunningToolChange>
     */
    public function runningToolChange(StateReplyDecision $decision): Option
    {
        return None::create();
    }
}
