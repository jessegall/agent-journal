<?php

declare(strict_types=1);

namespace Tests\Engine\ShellComparing;

use App\Engine\Shell\Comparing\Data\ReadingQuestionData;
use App\Engine\Shell\Comparing\HookProgram;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(HookProgram::class)]
final class HookProgramTest extends EngineTestCase
{
    public function test_a_question_without_learned_shapes_sends_them_as_an_object(): void
    {
        $reading = ['outcome' => 'invalid', 'isKnown' => true, 'isReadOnly' => false, 'wrapped' => 'cat a', 'microseconds' => 4];
        Http::fake(['hooks:54711/read' => Http::response([...$reading, 'segments' => [], 'actions' => []])]);

        $this->assertSame('invalid', $this->app->make(HookProgram::class)->readingOf(self::question())->outcome);
        Http::assertSent(static fn (Request $request): bool => $request->body() === json_encode([
            'command' => 'cat a',
            'dialect' => 'zsh',
            'learned' => (object) [],
            'fillsSecrets' => true,
            'marksLine' => true,
        ]));
    }

    public function test_it_fails_when_the_program_gives_no_answer(): void
    {
        Http::fake(['hooks:54711/read' => Http::response(status: 503)]);

        $this->expectException(RequestException::class);

        $this->app->make(HookProgram::class)->readingOf(self::question());
    }

    /**
     * A question about a command no agent gave actions for.
     */
    private static function question(): ReadingQuestionData
    {
        return ReadingQuestionData::from(['command' => 'cat a', 'dialect' => ShellDialect::Zsh]);
    }
}
