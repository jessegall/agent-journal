<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Dto\HookToolUse;
use App\Engine\Drivers\Dto\NativeSubagentSighting;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A provider's hooks: how its native hook payload reads as a call, and how an answer is written as the reply its hook
 * relay plays back.
 */
interface ProviderHookProtocol
{
    /**
     * The hook call the program's payload stands for.
     *
     * @param  array<string, mixed>  $payload
     * @param  Option<string>  $projectFolder  the root of the project the program works in, when it is known
     * @return HookCall
     */
    public function callOf(array $payload, Option $projectFolder = new None()): HookCall;

    /**
     * What the program's payload says about the tool it used, also for a payload that was stored before.
     *
     * @param  array<string, mixed>  $payload
     * @return HookToolUse
     */
    public function toolUseOf(array $payload): HookToolUse;

    /**
     * The native child a hook payload reports starting or stopping; none for any other payload, and always none for a
     * provider whose program starts no native children.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<NativeSubagentSighting>
     */
    public function nativeSubagentOf(array $payload): Option;

    /**
     * What the hook script prints and exits with to give the program the answer; a stream it prints nothing on is left
     * out.
     *
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @return array{stdout?: string, stderr?: string, exitCode: int}
     */
    public function replyOf(HookCall $call, HookResponse $response): array;

    /**
     * Whether the program runs the shell line a hook answer rewrites in place of the one it requested.
     */
    public static function runsRewrittenShellLines(): bool;

    /**
     * Whether a submitted prompt is the program's own feedback, such as a reminder or a notice it put in, never what the
     * user typed.
     */
    public static function isProgramFeedback(string $prompt): bool;
}
