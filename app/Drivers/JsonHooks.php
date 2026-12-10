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
    private const string SHELL_TOOL = 'Bash';

    private const int DENIED_EXIT_CODE = 2;

    /**
     * Makes the hook call out of a hook payload.
     */
    public function callOf(array $payload): HookCall
    {
        $event = self::textAt($payload, 'hook_event_name');
        $toolName = self::textAt($payload, 'tool_name');
        $shell = $this->shellCallOf($payload, $toolName);

        return new HookCall($event, $toolName, $shell, $payload);
    }

    /**
     * Gives the stdout, stderr and exit code that answer a hook call.
     */
    public function replyOf(HookCall $call, HookAnswer $answer): array
    {
        if ($answer->decision === HookDecision::Deny) {
            return [
                'stdout' => '',
                'stderr' => $answer->reason,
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
    abstract protected function outputOf(mixed $response): string;

    /**
     * Gives the shell call the payload holds, or none when the tool is not the shell.
     *
     * @param  array<string, mixed>  $payload
     * @return Option<ShellCall>
     */
    private function shellCallOf(array $payload, string $toolName): Option
    {
        if ($toolName !== self::SHELL_TOOL) {
            return None::create();
        }

        $input = is_array($payload['tool_input'] ?? null) ? $payload['tool_input'] : [];
        $command = self::textAt($input, 'command');
        $toolCallId = self::textAt($payload, 'tool_use_id');
        $output = $this->outputOf($payload['tool_response'] ?? '');

        return new Some(new ShellCall($toolCallId, $command, $output));
    }

    /**
     * Gives the text at the key, or an empty text when there is none.
     *
     * @param  array<array-key, mixed>  $values
     */
    private static function textAt(array $values, string $key): string
    {
        if (is_string($values[$key] ?? null)) {
            return $values[$key];
        }

        return '';
    }
}
