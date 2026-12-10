<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Settings;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Contracts\SettingCommandFactory as SettingCommandsContract;
use App\Deprecated\Settings\CoreSettingCatalogue;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Dtos\BooleanSettingValue;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Dtos\DecimalSettingValue;
use App\Deprecated\Settings\Dtos\GroupReference;
use App\Deprecated\Settings\Dtos\InheritedSettingValue;
use App\Deprecated\Settings\Dtos\IntegerChoiceValue;
use App\Deprecated\Settings\Dtos\IntegerSettingValue;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Dtos\TextChoiceValue;
use App\Deprecated\Settings\Dtos\TextSettingValue;
use App\Deprecated\Settings\Exceptions\SettingHandleUnknown;
use App\Deprecated\Settings\Setting\SettingCommandFactory;
use App\Engine\Reflection\CachedReflectorFactory;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures\Domains\Reviews\ReviewsDomain;
use Tests\Fixtures\Domains\Reviews\Settings\ReviewSetting;
use Tests\Deprecated\TestCase;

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
        $this->commands = new SettingCommandFactory($registry, new CachedReflectorFactory());
        $this->reviews = $registry->definition('Reviews');
    }

    public function test_each_command_is_addressed_by_the_registered_owner_and_key(): void
    {
        $reviews = $this->reviews;

        $expected = new SetSettingCommand(new SettingReference('Reviews', 'title'), new TextSettingValue('Weekly'), 3);
        $actual = $this->commands->string($reviews->title, 'Weekly', 3);
        $this->assertEquals(
            $expected,
            $actual,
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
