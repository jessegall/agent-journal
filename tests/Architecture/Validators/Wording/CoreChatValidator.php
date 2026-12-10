<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\CoreDomainText;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Core's backend names neither chat nor conversation in a file name, a declaration, a comment or a string. Each fault
 * is "line<TAB>the line", or "1<TAB>core file names Chat" for a file name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class CoreChatValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'core-chat:1';
    }

    public function paths(): array
    {
        return [base_path('app')];
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/CoreDomainText.php')];
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        if (CoreDomainText::namesChatWord(substr($file->path, strlen(base_path()) + 1))) {
            $faults[] = "1\tcore file names Chat";
        }

        foreach (explode("\n", $file->code) as $index => $line) {
            if (CoreDomainText::namesChatWord($line)) {
                $faults[] = ($index + 1)."\t".trim($line);
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Move these into domain/Chat or name what they are.';
    }

    // ----------[ Tests ]----------

    /**
     * Core's backend names neither chat nor conversation in files, declarations, comments or strings.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('conversation words are found in file names declarations comments and text', ['tests/Deprecated/Fixtures/CoreDomainText/app/Support/ConversationItem.php'], ['1	core file names Chat', '7	/** Counts conversational records. */', '8	final class ConversationItem', '10	public function currentConversations(): string', '12	return \'Open a conversation\';'])];
            }

            public function test_no_core_file_names_chat(): void
            {
                $faults = self::validatorFaults(CoreChatValidator::class, 'app');

                $this->assertNoResults($faults, ArchitectureTester::messageOf(CoreChatValidator::class));
            }

            public function test_conversation_words_are_found_in_file_names_declarations_comments_and_text(): void
            {
                $fixture = 'tests/Deprecated/Fixtures/CoreDomainText/app/Support/ConversationItem.php';
                $faults = self::validatorFaults(CoreChatValidator::class, $fixture);

                $actual = array_map(
                    fn (string $finding) => explode("\t", $finding, 2)[0],
                    explode("\n", $faults),
                );
                $this->assertSame(
                    ["{$fixture}:1", "{$fixture}:7", "{$fixture}:8", "{$fixture}:10", "{$fixture}:12"],
                    $actual,
                );
            }
        };
    }
}
