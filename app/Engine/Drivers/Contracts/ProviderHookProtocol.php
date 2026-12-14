<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Dtos\HookToolUse;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use PhpOption\Option;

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
    public function callOf(array $payload, Option $projectFolder): HookCall;

    /**
     * What the program's payload says about the tool it used, also for a payload that was stored before.
     *
     * @param  array<string, mixed>  $payload
     * @return HookToolUse
     */
    public function toolUseOf(array $payload): HookToolUse;

    /**
     * What the hook script prints and exits with to give the program the answer.
     *
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @return array{stdout: string, stderr: string, exitCode: int}
     */
    public function replyOf(HookCall $call, HookResponse $response): array;
}
