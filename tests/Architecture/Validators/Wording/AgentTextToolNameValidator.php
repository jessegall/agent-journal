<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Agents use the journal through its tools, and the command line is for the user at a terminal: no text in app, a
 * domain or the language files names a journal command line, except the files that write for the user's terminal. Each
 * fault is "path:line" of the text.
 *
 * @extends CodeValidator<string>
 */
final readonly class AgentTextToolNameValidator extends CodeValidator
{
    private const string COMMAND_LINE = '/\bjournal (?:skill|memory|question|plan|phase|task|message|reader|'
        .'command-type|command-request|output|doc|report|sequence|reminder|rule|check|worker|proof|agent|alias) [a-z]/';

    /**
     * The files that write for the user at a terminal, where a command line is the right text to show.
     */
    private const array FOR_THE_USER = [
        'app/Api/Connections/RunProjectCommandPayload.php',
    ];

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'agent-text-tool-names:1';
    }

    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), ['app', 'domain', 'lang']);
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);
        $isCode = self::regexMatch('#^(?:app|lang)/|^domain/(?:Core/)?[^/]+/src/#', $relative) === 1;

        if (! $isCode || in_array($relative, self::FOR_THE_USER, true)) {
            return [];
        }

        $texts = [
            ...NodeIndex::findInstanceOf($file->statements, String_::class),
            ...NodeIndex::findInstanceOf($file->statements, InterpolatedStringPart::class),
        ];

        $faults = [];

        foreach ($texts as $text) {
            if (self::regexMatch(self::COMMAND_LINE, $text->value) === 1) {
                $faults[] = "{$relative}:{$text->getStartLine()}";
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Name the tool in agent text, not a journal command line.';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            private const string FIXTURE = 'tests/Fixtures/AgentTextToolNameValidator/AgentTexts.php';

            public function test_a_command_line_in_the_text_of_app_is_found_by_its_line(): void
            {
                $found = $this->validator->collect($this->fileAt('app/Planted.php'));

                $this->assertSame(['app/Planted.php:9'], $found);
            }

            public function test_a_command_line_in_the_language_files_is_found(): void
            {
                $found = $this->validator->collect($this->fileAt('lang/en/planted.php'));

                $this->assertSame(['lang/en/planted.php:9'], $found);
            }

            public function test_a_file_that_writes_for_the_user_is_left_alone(): void
            {
                $file = $this->fileAt('app/Api/Connections/RunProjectCommandPayload.php');

                $this->assertSame([], $this->validator->collect($file));
            }

            public function test_a_file_outside_app_and_the_language_files_is_left_alone(): void
            {
                $this->assertSame([], $this->validator->collect($this->fileAt('tests/Planted.php')));
            }

            private function fileAt(string $relative): ParsedFile
            {
                $fixture = (string) file_get_contents(base_path(self::FIXTURE));
                // The path ends the code, so each file is its own text and the scan cache parses it once.
                $code = "{$fixture}\n// {$relative}\n";

                return ParsedFile::fromCode(base_path($relative), $code);
            }
        };
    }
}
