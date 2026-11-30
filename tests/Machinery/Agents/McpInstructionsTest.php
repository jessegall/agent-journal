<?php

declare(strict_types=1);

namespace Tests\Machinery\Agents;

use App\Mcp\Support\McpInstructions;
use Tests\Support\CommittedHookStack;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\TestText;
use Tests\TestCase;

/**
 * A started agent's start context notifies it once to use the journal MCP tools, and names no console command, token
 * or path: an agent reaches the journal through its tools alone.
 */
#[TestsMachinery(McpInstructions::class)]
final class McpInstructionsTest extends TestCase
{
    use CommittedHookStack;

    /** Words a console command of the journal would start with. */
    private const array CONSOLE_WORDS = ['php artisan', 'journal run', 'journal --', ':show', ' --'];

    public function test_the_instructions_name_no_console_command_token_or_path(): void
    {
        $instructions = TestText::words(new McpInstructions()->forCaller());

        $this->assertLessThan(1500, mb_strlen($instructions));

        foreach ([...self::CONSOLE_WORDS, '/', 'token'] as $word) {
            $this->assertStringNotContainsStringIgnoringCase($word, $instructions);
        }
    }
}
