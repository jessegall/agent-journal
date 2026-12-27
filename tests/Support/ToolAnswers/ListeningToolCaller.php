<?php

declare(strict_types=1);

namespace Tests\Support\ToolAnswers;

use App\Mcp\CallJournalTool;
use Illuminate\Foundation\Application;
use Laravel\Mcp\Server\Contracts\Method;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;
use Override;
use ReflectionClass;
use Tests\Support\Attributes\ToolTest;

/**
 * Calls a tool as the journal does, and hands each good answer of the tool under test to the recorded answers.
 */
final readonly class ListeningToolCaller implements Method
{
    public function __construct(private Method $caller, private RecordedAnswers $answers) {}

    /**
     * Lets the tests of the class that name a tool go through one of these.
     *
     * @param  Application  $app
     * @param  class-string  $test
     */
    public static function listenTo(Application $app, string $test): void
    {
        foreach (new ReflectionClass($test)->getAttributes(ToolTest::class) as $attribute) {
            $tool = $attribute->newInstance()->subject;

            $app->extend(CallJournalTool::class, static fn (Method $caller): self => new self(
                $caller,
                RecordedAnswers::ofTool($app->make($tool)),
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

        $response = $this->caller->handle($request, $context);

        if ($response instanceof JsonRpcResponse) {
            $this->answers->take($response->toArray()['result'] ?? [], $choices);
        }

        return $response;
    }
}
