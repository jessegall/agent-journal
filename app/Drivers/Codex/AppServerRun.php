<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\JsonLine;
use App\Drivers\JsonLinesRun;
use App\Engine\Drivers\DriverStart;
use App\Engine\Drivers\Enums\DriverOutputType;

/**
 * One running Codex app server: it opens or resumes a thread, starts a turn for each prompt and reads until the turn
 * completes, and interrupts the last turn to stop.
 */
final class AppServerRun extends JsonLinesRun
{
    private const string CLIENT_NAME = 'agent-journal';

    private const string CLIENT_VERSION = '6';

    private const array POLICY = ['approvalPolicy' => 'never', 'sandbox' => 'danger-full-access'];

    private string $threadId = '';

    private string $turnId = '';

    /**
     * Introduces the journal, then opens a new thread or resumes the start's one.
     */
    public function initialize(DriverStart $start): void
    {
        $client = ['clientInfo' => ['name' => self::CLIENT_NAME, 'version' => self::CLIENT_VERSION]];
        $this->request('initialize', 'initialize', $client);
        $this->answerTo('initialize');
        $this->writeJson(['method' => 'initialized']);

        $resumed = $start->resumedSessionId->map(self::resumeOf(...));
        [$method, $params] = $resumed->getOrElse(['thread/start', self::newThreadOf($start)]);
        $this->request('thread', $method, $params);
        $this->threadId = $this->answerTo('thread')->text('result', 'thread', 'id');
    }

    public function send(string $prompt): void
    {
        $input = [['type' => 'text', 'text' => $prompt]];
        $this->request('turn', 'turn/start', ['threadId' => $this->threadId, 'input' => $input]);
        $this->readTurn();
    }

    protected function stopRequest(): array
    {
        $params = ['threadId' => $this->threadId, 'turnId' => $this->turnId];

        return ['id' => 'interrupt', 'method' => 'turn/interrupt', 'params' => $params];
    }

    /**
     * The answer to the request with this id; an empty line once the program has ended.
     */
    private function answerTo(string $id): JsonLine
    {
        while (true) {
            $line = $this->readJson();

            if ($line->isEmpty() || $line->get()->text('id') === $id) {
                return $line->getOrElse(JsonLine::fromText('{}'));
            }
        }
    }

    /**
     * Reads a turn's lines, delivering each finished agent message, until the turn completes or the program ends.
     */
    private function readTurn(): void
    {
        $lastText = '';

        while (true) {
            $read = $this->readJson();

            if ($read->isEmpty()) {
                return;
            }

            $line = $read->get();
            $method = $line->text('method');

            if ($method === 'item/completed' && $line->text('params', 'item', 'type') === 'agentMessage') {
                $lastText = $line->text('params', 'item', 'text');
                $this->deliver(DriverOutputType::Text, $lastText);
            }

            if ($method === 'turn/completed') {
                $this->endTurn($line, $lastText);

                return;
            }
        }
    }

    private function endTurn(JsonLine $line, string $lastText): void
    {
        $this->turnId = $line->text('params', 'turn', 'id');
        $isCompleted = $line->text('params', 'turn', 'status') === 'completed';
        $type = $isCompleted ? DriverOutputType::TurnCompleted : DriverOutputType::TurnFailed;

        $this->deliver($type, $lastText);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function request(string $id, string $method, array $params): void
    {
        $this->writeJson(['id' => $id, 'method' => $method, 'params' => $params]);
    }

    /**
     * @return array{string, array<string, mixed>}
     */
    private static function resumeOf(string $threadId): array
    {
        return ['thread/resume', ['threadId' => $threadId, ...self::POLICY]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function newThreadOf(DriverStart $start): array
    {
        return ['model' => $start->model, 'cwd' => $start->workingDirectory, ...self::POLICY];
    }
}
