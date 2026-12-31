<?php

declare(strict_types=1);

namespace Tests\Engine\Settings;

use App\Engine\Machine\MachineReader;
use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\RequestLog\Queries\QueryRecorder;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Engine\Settings\Settings;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Instructions\InstructionsDomain;
use Illuminate\Filesystem\Filesystem;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesOutDomains;

#[TestSubject(SettingDeclarationRegistry::class)]
final class SettingDeclarationRegistryTest extends EngineTestCase
{
    use LeavesOutDomains;

    /**
     * @param  string  $key  as it was saved while the Agents domain declared it
     */
    #[TestWith(['presence.offline_after_minutes'])]
    #[TestWith(['drivers.open_minutes'])]
    public function test_the_engine_declares_what_it_reads_itself_under_the_key_it_was_saved_by(string $key): void
    {
        $this->actor();

        $settings = $this->app->make(Settings::class);

        $this->assertSame(15, $settings->numberOf($key));

        $this->dispatch(new UpdateSettingCommand($key, 40));

        $this->assertSame(40, $settings->numberOf($key));
        $this->assertNotContains($key, array_column($this->app->make(AgentsDomain::class)->settings(), 'key'));
    }

    public function test_a_setting_is_found_without_measuring_the_machine(): void
    {
        // It answers nothing, so any look at the machine fails.
        $files = Mockery::mock(Filesystem::class);

        $this->app->instance(MachineReader::class, new MachineReader($files, '/machine'));

        $declarations = $this->app->make(SettingDeclarationRegistry::class);

        $this->assertTrue($declarations->find(QueryRecorder::SWITCH)->isDefined());
        $this->assertTrue($declarations->find(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING)->isDefined());
    }

    public function test_an_agent_never_changes_a_switch_or_a_choice_but_those_of_disposable_agents(): void
    {
        $open = array_filter(
            $this->app->make(SettingDeclarationRegistry::class)->all(),
            static fn (SettingDeclaration $setting): bool => ! $setting->isForUsers
                && in_array($setting->type, [SettingType::Switch, SettingType::Choice], true)
                && $setting->group->isNot(SettingGroup::DisposableAgents),
        );

        $this->assertSame([], array_column($open, 'key'), 'Give each of these isForUsers: true.');
    }

    public function test_the_choice_to_publish_automatically_holds_while_instructions_are_off(): void
    {
        $this->actor();

        $this->dispatch(new UpdateSettingCommand(AutomaticPublishing::SETTING, true));

        $domains = $this->domainsWithout(InstructionsDomain::class);
        $declarations = $this->app->make(SettingDeclarationRegistry::class, ['domains' => $domains]);
        $settings = $this->app->make(Settings::class, ['declarations' => $declarations, 'domains' => $domains]);

        $this->assertTrue($settings->isOn(AutomaticPublishing::SETTING));
    }
}
