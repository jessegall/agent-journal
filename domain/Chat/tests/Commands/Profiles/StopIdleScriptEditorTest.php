<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands\Profiles;

use App\Bus\Enums\CommandEntry;
use App\Profiles\Commands\StopIdleScriptEditor\StopIdleScriptEditorCommand;
use App\Profiles\ProfileKey;
use App\Resolvers\Agents\AgentResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(StopIdleScriptEditorCommand::class)]
final class StopIdleScriptEditorTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_a_due_timer_stops_only_the_current_generation(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = ProfileKey::fromString('agent');
        $id = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;
        $editor = AgentResolver::scriptEditorFor($profile, $this->journal->ownerUser()->id)->one()->resolve();
        $binding = $editor->getScriptEditorBinding($id);

        $this->journal->useServerClockAt($binding->due_at);

        $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'idle script editor',
            new StopIdleScriptEditorCommand($editor->id, $id, 0),
        );

        $this->assertNull($editor->getScriptEditorBinding($id)->stopped_at);

        $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'idle script editor',
            new StopIdleScriptEditorCommand($editor->id, $id, $binding->generation),
        );

        $this->assertNotNull($editor->getScriptEditorBinding($id)->stopped_at);
    }
}
