<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ToolFileScan;

/**
 * Core's backend names neither chat nor conversation in files, declarations, comments or strings.
 */
final class NoChatInCoreTest extends TestCase
{
    public function test_no_core_file_names_chat(): void
    {
        $scan = ToolFileScan::text('core-domain-text.php', 'coreChatFaultsIn');
        $faults = self::faultLines(self::scannedFindings($scan, ['app']));

        $this->assertNoResults($faults, 'Move these into domain/Chat or name what they are.');
    }

    public function test_conversation_words_are_found_in_file_names_declarations_comments_and_text(): void
    {
        $fixture = 'tests/Fixtures/CoreDomainText/app/Support/ConversationItem.php';
        $scan = ToolFileScan::text('core-domain-text.php', 'coreChatFaultsIn');
        $faults = self::scannedFindings($scan, [$fixture]);

        $this->assertSame(
            ["{$fixture}:1", "{$fixture}:7", "{$fixture}:8", "{$fixture}:10", "{$fixture}:12"],
            array_map(
                fn (string $finding) => explode("\t", $finding, 2)[0],
                explode("\n", self::faultLines($faults)),
            ),
        );
    }
}
