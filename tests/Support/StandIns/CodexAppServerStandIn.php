<?php

declare(strict_types=1);

namespace Tests\Support\StandIns;

use App\Engine\Records\Attributes\DecodesAnyJson;
use Override;

/**
 * The app server of Codex that is not there, written after its documentation.
 */
final class CodexAppServerStandIn extends ProgramStandIn
{
    private const string THREAD = '00000000-0000-4000-8000-000000000002';

    private const string TURN = '00000000-0000-4000-8000-000000000003';

    /**
     * The seconds between the tries of Codex, the last as long as the provider asks for.
     */
    private const array WAITS = [1, 2, 4, 365];

    private string $model = '';

    /**
     * {@inheritDoc}
     */
    #[Override]
    #[DecodesAnyJson]
    public function write(string $line): void
    {
        $request = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

        match ($request['method']) {
            'initialize' => $this->put(['id' => $request['id'], 'result' => []]),
            'thread/start', 'thread/resume' => $this->openThread($request),
            'turn/start' => $this->answer($request['id']),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $request
     */
    private function openThread(array $request): void
    {
        $this->model = $request['params']['model'];

        $this->put(['id' => $request['id'], 'result' => ['thread' => ['id' => self::THREAD], 'model' => $this->model]]);
    }

    /**
     * Answers the turn as its provider does for the model.
     */
    private function answer(string $requestId): void
    {
        $this->put(['id' => $requestId, 'result' => ['turn' => ['id' => self::TURN]]]);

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
        $item = ['type' => 'agentMessage', 'id' => 'message', 'text' => 'apple'];

        $this->put(
            self::notice('item/started', ['item' => [...$item, 'text' => '']]),
            self::notice('item/completed', ['item' => $item]),
            self::notice('turn/completed', ['turn' => ['id' => self::TURN, 'status' => 'completed', 'error' => null]]),
        );
    }

    private function replyAfter(int $seconds): void
    {
        $this->put($seconds);

        $this->reply();
    }

    private function replyAfterRefusal(): void
    {
        $this->put(self::refusal(), 1);

        $this->reply();
    }

    private function refuse(): void
    {
        foreach (self::WAITS as $seconds) {
            $this->put(self::refusal(), $seconds);
        }
    }

    private function refuseAfterTool(): void
    {
        $this->useTool();

        $this->refuse();
    }

    private function useTool(): void
    {
        $tool = ['type' => 'commandExecution', 'id' => 'command', 'status' => 'completed'];

        $this->put(self::notice('item/started', ['item' => $tool]), self::notice('item/completed', ['item' => $tool]));
    }

    /**
     * @return array<string, mixed>
     */
    private static function refusal(): array
    {
        return self::notice('error', [
            'error' => ['message' => 'Reconnecting... 1/5', 'codexErrorInfo' => 'serverOverloaded', 'additionalDetails' => null],
            'willRetry' => true,
            'turnId' => self::TURN,
        ]);
    }

    /**
     * @param  string  $method
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private static function notice(string $method, array $parameters): array
    {
        return ['method' => $method, 'params' => ['threadId' => self::THREAD, ...$parameters]];
    }
}
