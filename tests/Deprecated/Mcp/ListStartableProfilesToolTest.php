<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\ListStartableProfilesTool;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent lists what it may dispatch a child with: every current profile, and its own session's driver, account,
 * model and effort for the child to take.
 */
#[TestsMcpTool(ListStartableProfilesTool::class)]
final class ListStartableProfilesToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Lead'));
    }

    public function test_an_agent_lists_every_profile_and_its_start(): void
    {
        $start = $this->journal->owner()->installProfiles()->signedStart('Main');

        $response = $this->journal->mcpTool($start, ListStartableProfilesTool::NAME, []);
        $listed = json_decode((string) $response->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);
        $current = $this->journal->activeProfileKeys();

        $this->assertSame($current, array_column($listed['profiles'], 'key'));
        $this->assertSame(
            [$start->session->driver_key->key, $start->session->account_id, $start->session->model],
            [$listed['driver'], $listed['account_id'], $listed['model']],
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
