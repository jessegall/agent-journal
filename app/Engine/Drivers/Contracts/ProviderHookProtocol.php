<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Dto\BesideTask;
use App\Engine\Drivers\Dto\HookToolUse;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ScriptReply;
use App\Engine\Drivers\Subagents\NativeSubagentIdentity;
use App\Engine\Drivers\Subagents\NativeSubagentMessage;
use App\Engine\Drivers\Subagents\NativeSubagentSighting;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A provider's hooks: how its native hook payload reads as a call, and how an answer is written as the reply its hook
 * relay plays back.
 */
interface ProviderHookProtocol
{
    /**
     * The switch of the settings for whether a terminal shows the lines the journal adds to its agent's context.
     */
    public const string SHOW_CONTEXT = 'hooks.show_context';

    /**
     * The hook call the driver's payload stands for.
     *
     * @param  array<string, mixed>  $payload
     * @param  Option<string>  $projectFolder  the root of the project the driver works in, when it is known
     * @return HookCall
     */
    public function callOf(array $payload, Option $projectFolder = new None()): HookCall;

    /**
     * What the driver's payload says about the tool it used, also for a payload that was stored before.
     *
     * @param  array<string, mixed>  $payload
     * @return HookToolUse
     */
    public function toolUseOf(array $payload): HookToolUse;

    /**
     * The native child a hook payload reports starting or stopping; none for any other payload, and always none for a
     * provider whose driver starts no native children.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<NativeSubagentSighting>
     */
    public function nativeOf(array $payload): Option;

    /**
     * The native child that made the hook call, or that the call reports starting or stopping; none for a call of the
     * agent itself.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<NativeSubagentIdentity>
     */
    public function callingNativeOf(array $payload): Option;

    /**
     * The native child the finished tool of the payload says it started; none for any other payload.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<NativeSubagentIdentity>
     */
    public function dispatchedNativeOf(array $payload): Option;

    /**
     * The message the finished tool of the payload brought to a native child, or from one to its agent; none for any
     * other payload, and always none for a driver without such a tool.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<NativeSubagentMessage>
     */
    public function nativeMessageOf(array $payload): Option;

    /**
     * The path of a file that lies in the worktree the driver made for a native child, from that worktree; any other path
     * as it is.
     */
    public function pathInNativeWorktree(string $path): string;

    /**
     * The driver's own id of the native child whose worktree holds the file; none for a file in no such worktree, and
     * always none for a driver that makes none.
     *
     * @param  string  $path
     * @return Option<string>
     */
    public function nativeOfWorktree(string $path): Option;

    /**
     * The id the driver gave the tool call behind a request to the journal's tools, from what the request says about
     * itself; none for a driver that sends no such id.
     *
     * @param  array<string, mixed>  $meta
     * @return Option<string>
     */
    public function toolCallIdOf(array $meta): Option;

    /**
     * Whether the driver also sends the end of a tool of a server that failed.
     */
    public function endsFailedServerTools(): bool;

    /**
     * What the hook script prints and exits with to give the driver the answer; a stream it prints nothing on is left
     * out.
     *
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @return ScriptReply
     */
    public function replyOf(HookCall $call, HookResponse $response): ScriptReply;

    /**
     * The reply that also shows the user, in the driver's terminal, the context lines the agent reads with it; the reply
     * as it is for an answer without them, or a driver that cannot show them.
     *
     * @param  ScriptReply  $reply
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @return ScriptReply
     */
    public function withShownContext(ScriptReply $reply, HookCall $call, HookResponse $response): ScriptReply;

    /**
     * Gives the reply that keeps the turn going and shows its user only the line.
     */
    public function shortStopOf(HookCall $call, string $line): ScriptReply;

    /**
     * Whether the driver runs the shell line a hook answer rewrites in place of the one it requested.
     */
    public static function runsRewrittenShellLines(): bool;

    /**
     * Whether a submitted prompt is the driver's own feedback, such as a notice it put in, never what the
     * user typed.
     */
    public static function isDriverFeedback(string $prompt): bool;

    /**
     * The prompts a used tool has the driver send itself later, such as those of a cron job; none for any other tool.
     *
     * @param  string  $toolName
     * @param  array<string, mixed>  $payload  what the driver told of the used tool
     * @return list<string>
     */
    public static function scheduledPromptsOf(string $toolName, array $payload): array;

    /**
     * What the driver started itself, such as a monitor, and still runs beside the turn that stopped.
     *
     * @param  array<string, mixed>  $payload  what the driver told as the turn stopped
     * @return list<BesideTask>
     */
    public static function tasksBesideTurn(array $payload): array;
}
