<?php

declare(strict_types=1);

namespace Tests\Everything;

use App\Engine\Drivers\Contracts\ToolIndex;
use Illuminate\Http\Response;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\Everything\Calls\Caller;
use Tests\Everything\Calls\CallsWithEachInput;
use Tests\Everything\Calls\ToolList;
use Tests\Everything\Inputs\CallInput;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Everything\Inputs\RuleInputs;
use Tests\Everything\Inputs\RuleValueMaker;
use Tests\Everything\Inputs\ToolInputs;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\TimeLimits\TimeLimit;
use Throwable;

/**
 * Calls every tool as the program of an agent does, and those only an owner may use as that owner, with each input its
 * schema gives, in a journal full of records.
 */
#[WalkerTest]
#[TimeLimit(60, 'it calls a tool with each of its inputs in a journal full of records')]
final class EveryToolTest extends FullDatabaseTestCase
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
        $this->address = ToolList::callerOf($name) === Caller::User ? '/mcp' : '/agent/mcp/v1';
        $this->callAs(ToolList::callerOf($name));

        $tool = $this->app->make($this->app->make(ToolIndex::class)->classNamed($name)->get());

        $call = function (CallInput $input) use ($name): TestResponse {
            $this->keepFiles();

            $response = $this->answerOf($name, $input->values);
            $answer = json_decode((string) $response->json('result.content.0.text'), true);

            // A tool that asks first goes on once the agent answered.
            return is_array($answer) && isset($answer['question'], $answer['confirm'])
                ? $this->answerOf(
                    'journal_confirm',
                    ['id' => $answer['confirm'], 'answer' => 'Yes, it is no longer needed by anyone.'],
                )
                : $response;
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
            return $this->postJson($this->address, $call);
        } catch (Throwable $failure) {
            // In a test the server of the tools passes on what the program of an agent would get as a failure.
            $response = new Response(status: Response::HTTP_INTERNAL_SERVER_ERROR);

            return TestResponse::fromBaseResponse($response->withException($failure));
        }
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
