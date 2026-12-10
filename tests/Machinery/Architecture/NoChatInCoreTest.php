<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\CoreChatValidator;
use Tests\Architecture\TestCase;

/**
 * Core's backend names neither chat nor conversation in files, declarations, comments or strings.
 */
final class NoChatInCoreTest extends TestCase
{
    public function test_no_core_file_names_chat(): void
    {
        $faults = self::validatorFaults(CoreChatValidator::class, 'app');

        $this->assertNoResults($faults, ArchitectureTester::messageOf(CoreChatValidator::class));
    }

    public function test_conversation_words_are_found_in_file_names_declarations_comments_and_text(): void
    {
        $fixture = 'tests/Fixtures/CoreDomainText/app/Support/ConversationItem.php';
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
}
