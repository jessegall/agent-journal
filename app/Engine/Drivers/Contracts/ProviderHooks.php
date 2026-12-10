<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\HookAnswer;
use App\Engine\Drivers\HookCall;

/**
 * A provider's hooks: how its native hook payload reads as a call, and how an answer is written as the reply its hook
 * relay plays back.
 */
interface ProviderHooks
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function callOf(array $payload): HookCall;

    /**
     * @return array{stdout: string, stderr: string, exitCode: int}
     */
    public function replyOf(HookCall $call, HookAnswer $answer): array;
}
