<?php

declare(strict_types=1);

namespace Tests\Commands\Profiles;

use App\Resolvers\Agents\AgentResolver;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use App\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use App\Profiles\Dtos\DraftExpectation;
use App\Profiles\Enums\CommandFolder;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftRevision;
use App\Profiles\Models\ProfileRevision;
use App\Profiles\ProfileKey;
use App\Profiles\ProfileProposal;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Exceptions\InvalidScript;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\PostChatMessage\PostChatMessageCommand;
use Domain\Chat\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestId;
use Tests\TestCase;

#[TestsCommand(SaveProfileDraftCommand::class)]
final class SaveProfileDraftTest extends TestCase
{
    use CommitsHookRecords;

    private const string REVISION_TWO = 'revision 2';

    protected const array TABLES = [
        'profile_draft_revisions', 'profile_drafts', 'profile_revisions', 'profiles', 'agents',
    ];

    private const array COMMANDS = [
        'tests' => [
            'executable' => '/usr/local/bin/composer',
            'arguments' => ['test:affected', '--no-interaction'],
            'directory' => 'workspace',
            'effects' => ['read', 'test'],
            'timeout_seconds' => 600,
        ],
    ];

    /**
     * Chat, which starts a script editor and grants its saves.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_numbered_saves_keep_one_revision_counter_and_refuse_invalid_source(): void
    {
        $this->journal->actAsUserId(TestId::of(1));
        $commands = $this->app->make(CommandBus::class);
        $profile = ProfileKey::fromString('draft-test');

        $this->assertThrows(
            fn () => $commands->run(
                new SaveProfileDraftCommand($profile, expectedRevision: 0, source: new ScriptSource('syntax error')),
            ),
            InvalidScript::class,
        );
        $this->assertSame(
            1,
            $commands->run(new SaveProfileDraftCommand($profile, expectedRevision: 0, source: ScriptSource::none()))->get(),
        );

        $draft = ScriptSource::fromDefinitions("ON STOP\nRUN tests\nEND", self::COMMANDS);
        $this->assertSame(
            2,
            $commands->run(new SaveProfileDraftCommand($profile, expectedRevision: 1, source: $draft))->get(),
        );
        $this->assertThrows(
            fn () => $commands->run(
                new SaveProfileDraftCommand($profile, expectedRevision: 1, source: ScriptSource::none()),
            ),
            ProfileDraftRefused::class,
            self::REVISION_TWO,
        );

        $this->assertSame(1, ProfileDraft::query()->count());
        $this->assertSame(2, ProfileDraftRevision::query()->count());
        $latest = ProfileDraftRevision::query()->where('revision', 2)->sole();
        $this->assertSame(TestId::of(1), $latest->getAttribute('author_id'));
        $this->assertSame($draft->toArray(), $latest->script_source->toArray());
        $this->assertSame(CommandFolder::Workspace, $latest->script_source->definitions()['tests']->folder);
        $actor = $this->journal->idleAgent('Editor', 'writing-subagent')->agentCalled('Editor');
        $this->journal->actAsAgentIds($actor->id, TestId::of(87));
        $this->assertThrows(
            fn () => $commands->run(new ActivateProfilesCommand($this->proposal())),
            CommandAdmissionRefused::class,
        );
    }

    public function test_a_bound_editor_is_refused_a_save_before_the_granting_message_reached_it(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = ProfileKey::fromString('agent');
        $bindingId = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;
        $editor = AgentResolver::scriptEditorFor($profile, $this->journal->ownerUser()->id)->one()->resolve();
        $binding = $editor->getScriptEditorBinding($bindingId);
        $this->journal->asOwner(new PostChatMessageCommand($binding->chat_id, 'Save it.', editorSaveVersion: 0));
        $this->journal->actAsAgentIds($binding->agent_id, $binding->agent->latestSession->id);
        $save = new SaveProfileDraftCommand($profile, ScriptSource::none(), expectedRevision: 0, expectedWorkingVersion: 0);

        $this->assertThrows(
            fn () => $this->journal->run($save),
            ProfileDraftRefused::class,
            ProfileDraftRefused::savePermissionExpired()->getMessage(),
        );
    }

    public function test_activation_refuses_the_whole_proposal_if_a_saved_draft_changed(): void
    {
        $this->journal->actAsUserId(TestId::of(1));
        $commands = $this->app->make(CommandBus::class);
        $profile = ProfileKey::fromString('draft-test');

        $commands->run(new SaveProfileDraftCommand($profile, expectedRevision: 0, source: ScriptSource::none()));
        $activation = new ActivateProfilesCommand($this->proposal(), DraftExpectation::fromOptions(['draft-test=1']));
        $first = $commands->run($activation)->get();
        $this->assertTrue($first->profiles[0]->script->after->isEmpty());

        $commands->run(
            new SaveProfileDraftCommand($profile, expectedRevision: 1, source: new ScriptSource('# Second draft')),
        );
        $this->assertThrows(fn () => $commands->run($activation), ProfileDraftRefused::class, self::REVISION_TWO);
        $this->assertThrows(
            fn () => $commands->run(
                new SaveProfileDraftCommand($profile, expectedRevision: 2, source: new ScriptSource('RUN tests')),
            ),
            InvalidScript::class,
        );
        $this->assertSame(2, ProfileRevision::query()->count());
    }

    public function test_named_commands_require_an_absolute_executable_and_workspace_effects(): void
    {
        $definition = self::COMMANDS['tests'];

        $this->assertThrows(
            fn () => ScriptSource::fromDefinitions('', ['tests' => [...$definition, 'executable' => 'composer']]),
            ProfileDraftRefused::class,
        );
        $this->assertThrows(
            fn () => ScriptSource::fromDefinitions('', ['tests' => [...$definition, 'effects' => ['read:protected']]]),
            ProfileDraftRefused::class,
        );
    }

    private function proposal(): ProfileProposal
    {
        return ProfileProposal::fromConfiguration(['profiles' => [
            'draft-test' => ['base' => 'writing-subagent', 'tier' => 3],
            'another-draft' => ['base' => 'writing-subagent', 'tier' => 3],
        ]]);
    }
}
