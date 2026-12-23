<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/** Provides a real agent, its working chat, and a scheduled message. */
trait UsesAutomationTools
{
    use SeedsAccounts;

    /** @return array{Actor, string, Actor} */
    private function workingHome(): array
    {
        $this->travelTo('2027-02-01T08:00:00Z');

        $user = $this->actor();
        $agent = $this->agentActor();
        $home = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);

        $this->workInRun($agent, $home->id);

        return [$agent, $home->id, $user];
    }

    /** @return array<string, mixed> */
    private static function definition(): array
    {
        return [
            'title' => 'Release check',
            'trigger' => [
                'localTime' => '2027-02-01T09:00',
                'timezone' => 'UTC',
            ],
            'action' => [
                'key' => 'chat.send_message',
                'input' => ['text' => 'Check the release.'],
            ],
            'limit' => 'hourly',
        ];
    }

    /** @return array<string, mixed> */
    private static function creation(): array
    {
        return [
            ...self::definition(),
            'requestKey' => 'release-check',
        ];
    }

    /** The automation the agent made through the tool. */
    private function createdBy(Actor $agent): Automation
    {
        $this->asActor($agent, static function (): void {
            JournalServer::tool(CreateAutomationTool::class, self::creation())->assertHasNoErrors();
        });

        return Automation::query()->sole();
    }
}
