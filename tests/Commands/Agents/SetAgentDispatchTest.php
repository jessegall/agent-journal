<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Access\Data\SessionAuthorization;
use App\Access\Exceptions\ActorNotAllowed;
use App\Agents\Commands\SetAgentDispatch\SetAgentDispatchCommand;
use App\Agents\Enums\DispatchSetting;
use App\Agents\Exceptions\DispatchSettingRefused;
use App\Agents\Models\Agent;
use App\Records\Exceptions\RecordUnavailable;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Contracts\AgentProfileReader;
use Illuminate\Support\Str;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner sets an agent's dispatch rights one at a time: journal dispatch off also turns native off, native needs
 * journal dispatch, each agent keeps its own settings, and only the owner sets them.
 */
#[TestsCommand(SetAgentDispatchCommand::class)]
final class SetAgentDispatchTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles()->idleAgent('Lead')->idleAgent('Scout');
    }

    public function test_each_setting_combines_with_the_profiles_setting_as_the_truth_table_says(): void
    {
        $this->assertSame([true, false], $this->rightsOf('Lead'));

        $this->set('Lead', DispatchSetting::Native, true);
        $this->assertSame([true, true], $this->rightsOf('Lead'));

        $this->set('Lead', DispatchSetting::Journal, false);
        $this->assertSame([false, false], $this->rightsOf('Lead'));

        $this->set('Lead', DispatchSetting::Journal, true);
        $this->assertSame([true, false], $this->rightsOf('Lead'));
    }

    public function test_native_dispatch_without_journal_dispatch_is_refused_and_nothing_changes(): void
    {
        $this->set('Lead', DispatchSetting::Journal, false);

        $this->assertThrows(fn () => $this->set('Lead', DispatchSetting::Native, true), DispatchSettingRefused::class);

        $this->assertSame([false, false], $this->rightsOf('Lead'));
    }

    public function test_each_agent_keeps_its_settings_and_a_repeat_changes_nothing(): void
    {
        $this->set('Lead', DispatchSetting::Journal, false);
        $this->set('Lead', DispatchSetting::Journal, false);

        $this->assertSame([[false, false], [true, false]], [$this->rightsOf('Lead'), $this->rightsOf('Scout')]);
    }

    public function test_only_the_owner_sets_them_and_a_missing_agent_is_not_found(): void
    {
        $this->journal->user('Member')->admitInboxMember('Member');
        $lead = $this->journal->agentCalled('Lead');
        $byMember = fn () => $this->journal->actAsInboxMember('Member')->run(
            new SetAgentDispatchCommand($lead->id, DispatchSetting::Journal, false),
        );
        $unknownId = Str::lower((string) Str::ulid());
        $ofUnknown = fn () => $this->journal->asOwner(
            new SetAgentDispatchCommand($unknownId, DispatchSetting::Journal, false),
        );

        $this->assertThrows($byMember, ActorNotAllowed::class);
        $this->assertThrows($ofUnknown, RecordUnavailable::class);
        $this->assertSame([true, false], $this->rightsOf('Lead'));
    }

    private function set(string $agent, DispatchSetting $setting, bool $isEnabled): void
    {
        $agentId = $this->journal->agentCalled($agent)->id;

        $this->journal->asOwner(new SetAgentDispatchCommand($agentId, $setting, $isEnabled));
    }

    /**
     * Whether the agent may dispatch journal subagents and its driver's own, as its profile and settings say.
     *
     * @return array{bool, bool}
     */
    private function rightsOf(string $agent): array
    {
        $model = AgentResolver::option($this->journal->agentCalled($agent)->id)->resolve()->get();
        $profile = $this->profileOf($model);

        return [$model->canDispatch($profile), $model->canDispatchNative($profile)];
    }

    private function profileOf(Agent $agent): SessionAuthorization
    {
        $key = $agent->profile_key;

        return $this->app->make(AgentProfileReader::class)->snapshotFor($key)->authorization;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
