<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\StartSubjectChat\StartSubjectChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Support\ScriptEditorProfile;
use Domain\Chat\Tests\Support\SeedsScript;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Profiles\Data\CreateProfileData;
use Illuminate\Support\Facades\Queue;

#[CommandTest(StartSubjectChatCommand::class)]
final class StartSubjectChatTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsScript;

    public function test_two_chats_share_the_hidden_profile_and_each_agent_reads_the_subject(): void
    {
        Queue::fake();

        $this->actor();

        $accountId = $this->codexAccount('Work');
        $script = $this->script();

        $this->dispatch($this->commandFor($script->id, $accountId));

        $chat = $this->dispatch($this->commandFor($script->id, $accountId));

        $message = $this->domain(InboxesApi::class)->findOrFail($chat->id)->messages()->sole();
        $read = $this->app->make(MessageTextWriter::class)->textOf($message);

        $this->assertDatabaseCount('profiles', 1);
        $this->assertDatabaseCount('agent_profiles', 2);
        $this->assertStringContainsString($script->id, $read);
        $this->assertStringContainsString($script->name, $read);
    }

    private function commandFor(string $scriptId, string $accountId): StartSubjectChatCommand
    {
        $chat = CreateChatData::from(['label' => 'Review', 'model' => 'gpt-6-luna', 'effort' => 'low']);
        $message = CreateMessageData::from(['body' => 'Hello']);

        return new StartSubjectChatCommand(
            $accountId,
            new RecordReference('script', $scriptId),
            ScriptEditorProfile::KEY,
            CreateProfileData::from(ScriptEditorProfile::values()),
            $chat,
            $message,
        );
    }
}
