<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\ProviderHooks;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookAnswer;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Hooks whose payload is the JSON Claude and Codex both send: the event, the tool and, for the shell tool, its command.
 * A denied tool call ends with 2 and the reason on standard error, as both read it.
 */
abstract readonly class JsonHooks implements ProviderHooks
{
    private const int DENIED_EXIT_CODE = 2;

    /**
     * Makes the hook call out of a hook payload.
     */
    public function callOf(array $payload): HookCall
    {
        $hook = HookPayload::fromArray($payload);

        return new HookCall($hook->eventName(), $hook->toolName(), $this->shellCallOf($hook), $payload);
    }

    /**
     * Gives the stdout, stderr and exit code that answer a hook call.
     */
    public function replyOf(HookCall $call, HookAnswer $answer): array
    {
        if ($answer->decision === HookDecision::Deny) {
            return [
                'stdout' => '',
                'stderr' => $answer->reason->get(),
                'exitCode' => self::DENIED_EXIT_CODE,
            ];
        }

        return [
            'stdout' => $answer->context,
            'stderr' => '',
            'exitCode' => 0,
        ];
    }

    /**
     * What the shell tool printed, as this provider reports its tool response.
     */
    abstract protected function outputOf(HookPayload $hook): string;

    /**
     * Gives the shell call the payload holds, or none when the tool is not the shell.
     *
     * @return Option<ShellCall>
     */
    private function shellCallOf(HookPayload $hook): Option
    {
        if (! $hook->isShellTool()) {
            return None::create();
        }

        return new Some(new ShellCall($hook->toolCallId(), $hook->shellCommand(), $this->outputOf($hook)));
    }
}
