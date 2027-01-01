<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Engine\Drivers\Contracts\ToolIndex;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Everything\Inputs\CallInput;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Everything\Inputs\RuleInputs;
use Tests\Everything\Inputs\RuleValueMaker;
use Tests\Everything\Inputs\ToolInputs;
use Throwable;

/**
 * Calls a tool with each input its schema gives, as whoever may use it.
 */
trait CallsEveryTool
{
    use CallsWithEachInput;

    /**
     * Where the caller reaches the tools.
     */
    private string $address = '/agent/mcp/v1';

    #[DataProviderExternal(ToolList::class, 'all')]
    public function test_it_answers_or_refuses_in_words_with_every_input(string $name): void
    {
        $this->withExceptionHandling();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->prepareWalkedTool($name);

        $this->address = ToolList::callerOf($name) === Caller::User ? '/mcp' : '/agent/mcp/v1';

        $this->callAs(ToolList::callerOf($name));

        $tool = $this->app->make($this->app->make(ToolIndex::class)->classNamed($name)->get());

        $call = function (CallInput $input) use ($name): TestResponse {
            $this->keepFiles();
            $this->prepareWalkedToolCall($name);

            $response = $this->answerOf($name, $input->values);
            $answer = json_decode((string) $response->json('result.content.0.text'), true);

            // A tool that asks first goes on once the agent answered.
            if (is_array($answer) && isset($answer['question'], $answer['confirm'])) {
                return $this->answerOf(
                    'journal_confirm',
                    [
                        'id' => $answer['confirm'],
                        'answer' => 'Yes, it is no longer needed by anyone.',
                    ],
                );
            }

            return $response;
        };

        $make = static fn (RecordFinder $finder, array $heard): array => [
            new ToolInputs(new RuleInputs(new RuleValueMaker($finder)), $finder)->of($tool, $heard),
            $call,
        ];

        $this->assertEachRunsOrIsRefused('tool', $name, $make, self::refusalOf(...));
    }

    /**
     * What the tool answers over the address of its caller.
     *
     * @param  string  $tool
     * @param  array<string, mixed>  $arguments
     * @return TestResponse
     */
    private function answerOf(string $tool, array $arguments): TestResponse
    {
        $call = [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => $tool,
                'arguments' => (object) $arguments,
            ],
        ];

        try {
            $response = $this->postJson($this->address, $call);

            if ($response->baseResponse instanceof StreamedResponse) {
                return self::streamReply($response);
            }

            return $response;
        } catch (Throwable $failure) {
            // In a test the server of the tools passes on what the program of an agent would get as a failure.
            $response = new Response(status: Response::HTTP_INTERNAL_SERVER_ERROR);

            return TestResponse::fromBaseResponse($response->withException($failure));
        }
    }

    /**
     * Reads the reply to the call from the event stream, after any progress events.
     */
    private static function streamReply(TestResponse $response): TestResponse
    {
        $lines = explode("\n", $response->streamedContent());

        foreach ($lines as $line) {
            if (! str_starts_with($line, 'data:')) {
                continue;
            }

            $packet = json_decode(substr($line, strlen('data:')), true);

            if (is_array($packet) && ($packet['id'] ?? null) === 1) {
                return TestResponse::fromBaseResponse(new JsonResponse($packet, $response->baseResponse->getStatusCode()));
            }
        }

        throw new RuntimeException('The tool stream ended without a reply.');
    }

    /**
     * Why the tool refused, in the words the agent reads; blank when it did not.
     */
    private static function refusalOf(TestResponse $response): string
    {
        if ($response->status() >= 400) {
            return self::refusalIn($response);
        }

        $isRefused = $response->json('result.isError') === true;
        $words = $isRefused ? $response->json('result.content.0.text') : '';

        return (string) ($response->json('error.message') ?? $words);
    }
}
