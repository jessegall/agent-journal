<?php

declare(strict_types=1);

namespace Tests\Support\StandIns;

use App\Engine\Records\Attributes\DecodesAnyJson;
use Closure;
use Override;

/**
 * Claude Code in its stream-json mode that is not there, written after its documentation.
 */
final class ClaudeStreamJsonStandIn extends ProgramStandIn
{
    /**
     * The seconds between the tries of Claude Code, which grow to half a minute.
     */
    private const array WAITS = [1, 2, 4, 8, 16, 32, 32, 32];

    /**
     * @param  Closure(string): ProviderCase  $caseOf
     * @param  Closure(): void  $onSilence
     * @param  string  $model  the model it was started with
     */
    public function __construct(Closure $caseOf, Closure $onSilence, private readonly string $model)
    {
        parent::__construct($caseOf, $onSilence);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    #[DecodesAnyJson]
    public function write(string $line): void
    {
        $request = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

        match ($request['type']) {
            'control_request' => $this->put(['type' => 'control_response', 'response' => ['subtype' => 'success']]),
            'user' => $this->answer(),
            default => null,
        };
    }

    /**
     * Answers the turn as its provider does for the model.
     */
    private function answer(): void
    {
        match (($this->caseOf)($this->model)) {
            ProviderCase::Answers => $this->reply(),
            ProviderCase::Silent => $this->replyAfter(90),
            ProviderCase::OverloadedOnce => $this->replyAfterRefusal(),
            ProviderCase::Overloaded => $this->refuse(),
            ProviderCase::OverloadedAfterWork => $this->refuseAfterTool(),
            ProviderCase::GoneAfterWork => $this->useTool(),
        };
    }

    private function reply(): void
    {
        $this->put(
            self::message(['type' => 'text', 'text' => 'apple']),
            ['type' => 'result', 'subtype' => 'success', 'is_error' => false, 'result' => 'apple'],
        );
    }

    private function replyAfter(int $seconds): void
    {
        $this->put($seconds);

        $this->reply();
    }

    private function replyAfterRefusal(): void
    {
        $this->put(self::refusal(1, 1), 1);

        $this->reply();
    }

    private function refuse(): void
    {
        foreach (self::WAITS as $try => $seconds) {
            $this->put(self::refusal($try + 1, $seconds), $seconds);
        }
    }

    private function refuseAfterTool(): void
    {
        $this->useTool();

        $this->refuse();
    }

    private function useTool(): void
    {
        $result = ['type' => 'tool_result', 'tool_use_id' => 'tool', 'content' => 'done'];

        $this->put(
            self::message(['type' => 'tool_use', 'id' => 'tool', 'name' => 'Bash', 'input' => ['command' => 'ls']]),
            ['type' => 'user', 'message' => ['role' => 'user', 'content' => [$result]]],
        );
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private static function message(array $block): array
    {
        return ['type' => 'assistant', 'message' => ['role' => 'assistant', 'content' => [$block]]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function refusal(int $try, int $seconds): array
    {
        return [
            'type' => 'system',
            'subtype' => 'api_retry',
            'attempt' => $try,
            'max_retries' => 10,
            'retry_delay_ms' => $seconds * 1000,
            'error_status' => 529,
            'error' => 'overloaded',
        ];
    }
}
