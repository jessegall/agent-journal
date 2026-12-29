<?php

declare(strict_types=1);

namespace Tests\Support\ToolAnswers;

use App\Mcp\CallJournalTool;
use App\Mcp\JournalTool;
use App\Mcp\Tools\ConfirmTool;
use ArrayObject;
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
        private ArrayObject $asked,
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
        $asked = new ArrayObject();

        foreach (new ReflectionClass($test)->getAttributes(TestSubject::class) as $attribute) {
            $tool = $attribute->newInstance()->subject;

            // journal_confirm has no answer of its own: it gives that of the call it goes on with.
            $hasAnswer = is_a($tool, JournalTool::class, true) && $tool !== ConfirmTool::class;

            if (! $hasAnswer || new ReflectionClass($tool)->isAbstract()) {
                continue;
            }

            $app->extend(CallJournalTool::class, static fn (Method $caller): self => new self(
                $caller,
                RecordedAnswers::ofTool($app->make($tool)),
                $app->make(SentQueries::class),
                $asked,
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
        if ($request->get('name') !== $this->answers->tool->name() && ! $this->goesOn($request)) {
            return $this->caller->handle($request, $context);
        }

        $choices = new AnswerChoices();
        $choices->listen();

        $call = fn (): iterable|JsonRpcResponse => $this->caller->handle($request, $context);
        $response = $this->queries->during($this->answers->tool->name(), $call);

        if ($response instanceof JsonRpcResponse) {
            $this->take($response->toArray()['result'] ?? [], $choices);
        }

        return $response;
    }

    /**
     * Whether the call is journal_confirm going on with a question of the tool under test.
     */
    private function goesOn(JsonRpcRequest $request): bool
    {
        $arguments = (array) $request->get('arguments', []);

        return $request->get('name') === 'journal_confirm' && $this->asked->offsetExists($arguments['id'] ?? '');
    }

    /**
     * Records the answer; a question is noted in its place, so the answer of the call that goes on with it counts.
     *
     * @param  array<string, mixed>  $result
     * @param  AnswerChoices  $choices
     */
    private function take(array $result, AnswerChoices $choices): void
    {
        $answer = json_decode((string) ($result['content'][0]['text'] ?? ''), true);

        if (is_array($answer) && isset($answer['question'], $answer['confirm'])) {
            $this->asked->offsetSet($answer['confirm'], true);

            return;
        }

        $this->answers->take($result, $choices);
    }
}
