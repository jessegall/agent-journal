<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\CoreDomainText;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Core's backend names neither chat nor conversation in a file name, a declaration, a comment or a string. Each fault
 * is "line<TAB>the line", or "1<TAB>core file names Chat" for a file name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class CoreChatValidator extends ArchitectureValidator
{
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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('conversation words are found in file names declarations comments and text', ['tests/Fixtures/CoreDomainText/app/Support/ConversationItem.php'], ['1	core file names Chat', '7	/** Counts conversational records. */', '8	final class ConversationItem', '10	public function currentConversations(): string', '12	return \'Open a conversation\';'])];
    }
}
