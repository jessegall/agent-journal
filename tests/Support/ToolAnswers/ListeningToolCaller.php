<?php

declare(strict_types=1);

namespace Tests\Support\ToolAnswers;

use App\Mcp\CallJournalTool;
use App\Mcp\JournalTool;
use Illuminate\Foundation\Application;
use Laravel\Mcp\Server\Contracts\Method;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;
use Override;
use ReflectionClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ToolQueries\SentQueries;

/**
 * Calls a tool as the journal does. For the tool under test it counts the queries and records each good answer.
 */
final readonly class ListeningToolCaller implements Method
{
    public function __construct(
        private Method $caller,
        private RecordedAnswers $answers,
        private SentQueries $queries,
    ) {}

    /**
     * Lets the tests of a class whose subject is a tool go through one of these.
     *
     * @param  Application  $app
     * @param  class-string  $test
     */
    public static function listenTo(Application $app, string $test): void
    {
        $app->singleton(SentQueries::class);

        foreach (new ReflectionClass($test)->getAttributes(TestSubject::class) as $attribute) {
            $tool = $attribute->newInstance()->subject;

            if (! is_a($tool, JournalTool::class, true) || new ReflectionClass($tool)->isAbstract()) {
                continue;
            }

            $app->extend(CallJournalTool::class, static fn (Method $caller): self => new self(
                $caller,
                RecordedAnswers::ofTool($app->make($tool)),
                $app->make(SentQueries::class),
            ));
        }
    }

    /**
     * What the tool answers.
     *
     * @return iterable<JsonRpcResponse>|JsonRpcResponse
     */
    #[Override]
    public function handle(JsonRpcRequest $request, ServerContext $context): iterable|JsonRpcResponse
    {
        if ($request->get('name') !== $this->answers->tool->name()) {
            return $this->caller->handle($request, $context);
        }

        $choices = new AnswerChoices();
        $choices->listen();

        $call = fn (): iterable|JsonRpcResponse => $this->caller->handle($request, $context);
        $response = $this->queries->during($this->answers->tool->name(), $call);

        if ($response instanceof JsonRpcResponse) {
            $this->answers->take($response->toArray()['result'] ?? [], $choices);
        }

        return $response;
    }
}
