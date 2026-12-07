<?php

declare(strict_types=1);

namespace Tests\Unit\Settings;

use App\Domains\DomainRegistry;
use App\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Settings\Commands\SetBooleanSetting\SetBooleanSettingCommand;
use App\Settings\Commands\SetDecimalSetting\SetDecimalSettingCommand;
use App\Settings\Commands\SetIntegerChoice\SetIntegerChoiceCommand;
use App\Settings\Commands\SetIntegerSetting\SetIntegerSettingCommand;
use App\Settings\Commands\SetStringChoice\SetStringChoiceCommand;
use App\Settings\Commands\SetStringSetting\SetStringSettingCommand;
use App\Settings\Commands\SwitchSettingGroup\SwitchSettingGroupCommand;
use App\Settings\Contracts\SettingCommandFactory as SettingCommandsContract;
use App\Settings\CoreSettingCatalogue;
use App\Settings\Declarations\IntegerSetting;
use App\Settings\Dtos\Decimal;
use App\Settings\Dtos\GroupReference;
use App\Settings\Dtos\SettingReference;
use App\Settings\Enums\GroupSwitch;
use App\Settings\Exceptions\SettingHandleUnknown;
use App\Settings\Setting\SettingCommandFactory;
use App\Support\Reflection\CatalogueReflectorFactory;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures\Domains\Reviews\ReviewsDomain;
use Tests\Fixtures\Domains\Reviews\Settings\ReviewSetting;
use Tests\TestCase;

/**
 * The factory addresses each command by the registered owner and key of the declaration it is given, carries native
 * values only, and refuses a foreign enum case or an unregistered declaration before any command exists.
 */
final class SettingCommandsTest extends TestCase
{
    private SettingCommandsContract $commands;

    private ReviewSetting $reviews;

    protected function setUp(): void
    {
        parent::setUp();

        $registry = DomainRegistry::from([ReviewsDomain::class])->settingDeclarations(new CoreSettingCatalogue());
        $this->commands = new SettingCommandFactory($registry, new CatalogueReflectorFactory());
        $this->reviews = $registry->definition('Reviews');
    }

    public function test_each_command_is_addressed_by_the_registered_owner_and_key(): void
    {
        $reviews = $this->reviews;

        $this->assertEquals(
            new SetStringSettingCommand(new SettingReference('Reviews', 'title'), 'Weekly', 3),
            $this->commands->string($reviews->title, 'Weekly', 3),
        );
        $this->assertEquals(
            new SetBooleanSettingCommand(new SettingReference('Reviews', 'notify_owner'), false, 3),
            $this->commands->boolean($reviews->notifyOwner, false, 3),
        );
        $this->assertEquals(
            new SetIntegerSettingCommand(new SettingReference('Reviews', 'retry_limit'), 4, 0),
            $this->commands->integer($reviews->retryLimit, 4, 0),
        );
        $this->assertEquals(
            new SetDecimalSettingCommand(new SettingReference('Reviews', 'weight'), Decimal::parse('0.75'), 1),
            $this->commands->decimal($reviews->weight, Decimal::parse('0.75'), 1),
        );
        $this->assertEquals(
            new SetStringChoiceCommand(new SettingReference('Reviews', 'summary_style'), 'long', 1),
            $this->commands->stringChoice($reviews->summaryStyle, 'long', 1),
        );
        $this->assertEquals(
            new SetIntegerChoiceCommand(new SettingReference('Reviews', 'priority'), 1, 1),
            $this->commands->integerChoice($reviews->priority, 1, 1),
        );
        $this->assertEquals(
            new ResetSettingCommand(new SettingReference('Reviews', 'retry_limit'), 5),
            $this->commands->reset($reviews->retryLimit, 5),
        );
        $this->assertEquals(
            new SwitchSettingGroupCommand(new GroupReference('Reviews', 'review'), GroupSwitch::On, 5),
            $this->commands->switchGroup($reviews->review, GroupSwitch::On, 5),
        );
        $this->assertEquals(
            new SwitchSettingGroupCommand(new GroupReference('Reviews', 'review'), GroupSwitch::Off, 5),
            $this->commands->switchGroup($reviews->review, GroupSwitch::Off, 5),
        );
    }

    public function test_a_declaration_built_outside_the_registered_definition_is_unknown(): void
    {
        $this->expectException(SettingHandleUnknown::class);

        $this->commands->integer(IntegerSetting::make('retry_limit', 'Retry limit', 3), 4, 0);
    }

    public function test_a_reference_with_a_key_that_is_not_a_local_key_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        GroupReference::read('Reviews', 'a.b');
    }

    public function test_a_reference_without_an_owner_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        SettingReference::read(' ', 'retry_limit');
    }
}
