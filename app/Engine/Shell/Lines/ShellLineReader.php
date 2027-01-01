<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines;

use App\Engine\Shell\Contracts;
use App\Engine\Shell\Lines\Data\ReadQuestionData;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\ShellDialect;
use App\Engine\Shell\Models\LearnedClassification;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Has Rust read a shell line. A command no rule covers is read once more with the actions agents gave it.
 */
#[Scoped]
final readonly class ShellLineReader implements Contracts\ShellLineReader
{
    public function __construct(private HookProgram $program, private HookLineCache $hookLines) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $line, ShellDialect $dialect = ShellDialect::Bash): ShellLine
    {
        if ($dialect->isNot(ShellDialect::Bash)) {
            return $this->requestLine($line, $dialect);
        }

        foreach ($this->hookLines->find($line) as $known) {
            return $known;
        }

        $read = $this->requestLine($line, $dialect);

        $this->hookLines->add($read);

        return $read;
    }

    /**
     * The line as the program reads it, with the actions agents gave the commands no rule covers.
     *
     * @param  string  $line
     * @param  ShellDialect  $dialect
     * @return ShellLine
     */
    private function requestLine(string $line, ShellDialect $dialect): ShellLine
    {
        $question = ReadQuestionData::from([
            'command' => $line,
            'dialect' => $dialect,
        ]);

        $read = $this->program->read($question);
        $learned = self::learnedFor($read);

        if ($learned === []) {
            return $read;
        }

        return $this->program->read($question->withLearned($learned));
    }

    /**
     * The actions agents gave the commands of the line that no rule covers, by their shape.
     *
     * @param  ShellLine  $line
     * @return array<string, list<string>>
     */
    private static function learnedFor(ShellLine $line): array
    {
        $unknown = array_filter(
            $line->segments,
            static fn (CommandSegment $segment): bool => $segment->does->isUnknownToRules(),
        );

        $learned = [];

        foreach ($unknown as $segment) {
            foreach ($segment->shape as $shape) {
                foreach (LearnedClassification::query()->forShape($shape)->option() as $given) {
                    $learned[$shape] = array_column($given->givenActions(), 'value');
                }
            }
        }

        return $learned;
    }
}
