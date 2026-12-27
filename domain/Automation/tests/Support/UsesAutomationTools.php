<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

/**
 * Provides a real agent, its working chat, and a scheduled message.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
trait UsesAutomationTools
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * @return array{Actor, string, Actor}
     */
    private function workingHome(): array
    {
        $this->travelTo('2027-02-01T08:00:00Z');

        $user = $this->actor();
        $agent = $this->agentActor();
        $home = $this->openInbox('Talk', [$user, $agent]);

        $this->workInRun($agent, $home->id);

        return [$agent, $home->id, $user];
    }

    /**
     * @return array<string, mixed>
     */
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

    /**
     * @return array<string, mixed>
     */
    private static function creation(): array
    {
        return [
            ...self::definition(),
            'requestKey' => 'release-check',
        ];
    }

    /**
     * The automation the agent made through the tool.
     */
    private function createdBy(Actor $agent): Automation
    {
        $this->asActor($agent, static function (): void {
            JournalServer::tool(CreateAutomationTool::class, self::creation())->assertHasNoErrors();
        });

        return Automation::query()->sole();
    }

    /**
     * Another chat with only these members.
     */
    private function chatOf(Actor ...$members): string
    {
        return $this->openInbox('Other', array_values($members))->id;
    }

    /**
     * The automation the agent made through the tool in another chat than its own.
     */
    private function createdIn(string $chat, Actor $agent): Automation
    {
        $this->asActor($agent, static function () use ($chat): void {
            JournalServer::tool(CreateAutomationTool::class, [
                ...self::creation(),
                'chat' => $chat,
            ])->assertHasNoErrors();
        });

        return Automation::query()->sole();
    }

    /**
     * The automation after its user gave the answer.
     */
    private function decided(Automation $automation, Actor $user, bool $approved): Automation
    {
        $decision = new DecideAutomationReachCommand($automation->id, $automation->version, $approved);

        $this->asActor($user, fn () => $this->dispatch($decision));

        return $automation->refresh();
    }
}
