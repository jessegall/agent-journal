<?php

declare(strict_types=1);

namespace Tests\Unit\Settings;

use App\Domains\DomainRegistry;
use App\Settings\Commands\SetSetting\SetSettingCommand;
use App\Settings\Commands\SwitchSettingGroup\SwitchSettingGroupCommand;
use App\Settings\Contracts\SettingCommandFactory as SettingCommandsContract;
use App\Settings\CoreSettingCatalogue;
use App\Settings\Declarations\IntegerSetting;
use App\Settings\Dtos\BooleanSettingValue;
use App\Settings\Dtos\Decimal;
use App\Settings\Dtos\DecimalSettingValue;
use App\Settings\Dtos\GroupReference;
use App\Settings\Dtos\InheritedSettingValue;
use App\Settings\Dtos\IntegerChoiceValue;
use App\Settings\Dtos\IntegerSettingValue;
use App\Settings\Dtos\SettingReference;
use App\Settings\Dtos\TextChoiceValue;
use App\Settings\Dtos\TextSettingValue;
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
            new SetSettingCommand(new SettingReference('Reviews', 'title'), new TextSettingValue('Weekly'), 3),
            $this->commands->string($reviews->title, 'Weekly', 3),
        );
        $this->assertEquals(
            new SetSettingCommand(new SettingReference('Reviews', 'notify_owner'), new BooleanSettingValue(false), 3),
            $this->commands->boolean($reviews->notifyOwner, false, 3),
        );
        $this->assertEquals(
            new SetSettingCommand(new SettingReference('Reviews', 'retry_limit'), new IntegerSettingValue(4), 0),
            $this->commands->integer($reviews->retryLimit, 4, 0),
        );
        $this->assertEquals(
            new SetSettingCommand(
                new SettingReference('Reviews', 'weight'),
                new DecimalSettingValue(Decimal::parse('0.75')),
                1,
            ),
            $this->commands->decimal($reviews->weight, Decimal::parse('0.75'), 1),
        );
        $this->assertEquals(
            new SetSettingCommand(new SettingReference('Reviews', 'summary_style'), new TextChoiceValue('long'), 1),
            $this->commands->stringChoice($reviews->summaryStyle, 'long', 1),
        );
        $this->assertEquals(
            new SetSettingCommand(new SettingReference('Reviews', 'priority'), new IntegerChoiceValue(1), 1),
            $this->commands->integerChoice($reviews->priority, 1, 1),
        );
        $this->assertEquals(
            new SetSettingCommand(new SettingReference('Reviews', 'retry_limit'), new InheritedSettingValue(), 5),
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
