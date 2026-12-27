<?php

declare(strict_types=1);

namespace Tests\Support\ToolAnswers;

use App\Mcp\ToolAnswerReader;
use Laravel\Mcp\Server\Tool;
use PHPUnit\Framework\Assert;

/**
 * The answers of one tool as the journal ships them. A test holds each new answer against them, and a run that records
 * keeps the shape that fits all of them in a file of its own.
 */
final class RecordedAnswers
{
    /**
     * Says that a run records, when it is in the environment.
     */
    public const string RECORDS = 'JOURNAL_RECORDS_TOOL_ANSWERS';

    /**
     * The folder with a file for each recorded tool.
     */
    public const string FOLDER = __DIR__.'/../../../storage/framework/testing/tool-answers';

    private function __construct(public readonly Tool $tool) {}

    /**
     * The answers of the tool.
     */
    public static function ofTool(Tool $tool): self
    {
        return new self($tool);
    }

    /**
     * Records the answer, or refuses one of another shape than the journal ships. A refusal of the tool is no answer.
     *
     * @param  array<string, mixed>  $result  what the server gave back for the call
     * @param  AnswerChoices  $choices
     */
    public function take(array $result, AnswerChoices $choices): void
    {
        $text = $result['content'][0]['text'] ?? null;

        if ($text === null || ($result['isError'] ?? false)) {
            return;
        }

        $shape = AnswerShape::ofAnswer($text, $choices);

        if (getenv(self::RECORDS) === false) {
            $this->assertShipped($shape);

            return;
        }

        $this->record($shape);
    }

    /**
     * Refuses a shape the shipped one does not fit.
     */
    private function assertShipped(AnswerShape $shape): void
    {
        $shipped = app(ToolAnswerReader::class)->schemaOf($this->tool)->map(AnswerShape::fromSchema(...));
        $name = $this->tool->name();

        Assert::assertTrue(
            $shipped->filter(static fn (AnswerShape $shipped): bool => $shipped->fits($shape))->isDefined(),
            "The tool {$name} gives back something its page in the help does not show. Record it: composer tools:answers",
        );
    }

    /**
     * Keeps the shape that fits this answer and those before it.
     */
    private function record(AnswerShape $shape): void
    {
        if (! is_dir(self::FOLDER)) {
            mkdir(self::FOLDER, recursive: true);
        }

        $path = self::FOLDER."/{$this->tool->name()}.json";

        $known = is_file($path)
            ? AnswerShape::fromSchema(json_decode((string) file_get_contents($path), true)['schema'])->with($shape)
            : $shape;

        file_put_contents($path, json_encode([
            'file' => ToolAnswerReader::pathFor($this->tool),
            'schema' => $known->toArray(),
        ], JSON_THROW_ON_ERROR));
    }
}
