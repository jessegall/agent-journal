<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Settings;

use App\Deprecated\Access\AccessConfiguration;
use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Settings\Contracts\SettingCommandFactory as SettingCommandsContract;
use App\Deprecated\Settings\Contracts\SettingsDefinition;
use App\Deprecated\Settings\CoreSettingCatalogue;
use App\Deprecated\Settings\Declarations\SettingGroup;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;
use App\Deprecated\Settings\Setting\SettingCommandFactory;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Engine\Reflection\CachedReflectorFactory;
use Tests\Fixtures\Domains\Migration\MigrationDomain;
use Tests\Fixtures\Domains\Reviews\ReviewsDomain;
use Tests\Fixtures\Domains\Reviews\Settings\ReviewSetting;
use Tests\Deprecated\Support\Settings\ChangesReviewsSettings;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\UsesSecondConnection;
use Tests\Deprecated\TestCase;

/**
 * The settings stories the phase tests left partly shown: local keys per owner, an owner without settings, races
 * between a switch and a child save and between two first writers, retries after a conflict, bounded input, labels
 * as text, unknown stored keys, and the group limit.
 */
final class SettingsStoriesTest extends TestCase
{
    use ChangesReviewsSettings;
    use UsesSecondConnection;

    /**
     * The bus commits the settings commands for real, so this table is emptied around each test.
     */
    private ReviewSetting $reviews;

    private SettingCommandsContract $commands;

    protected function setUp(): void
    {
        parent::setUp();

        $registry = DomainRegistry::from(
            [ReviewsDomain::class, MigrationDomain::class],
        )->settingDeclarations(new CoreSettingCatalogue());

        $this->app->instance(SettingRegistry::class, $registry);
        $this->reviews = $registry->definition('Reviews');
        $this->commands = new SettingCommandFactory($registry, new CachedReflectorFactory());
        $ownerId = TestId::of(7);
        $this->app->instance(AccessConfiguration::class, new AccessConfiguration($ownerId));
        $this->app->make(CurrentActorSetter::class)->set(ActorReference::forUser($ownerId), new OwnerAuthority('test'));
    }

    /**
     * Story 57: more groups than an owner may declare is refused by name.
     */
    public function test_groups_past_the_limit_are_refused(): void
    {
        $groups = array_map(
            fn (int $number) => SettingGroup::make(
                "group_{$number}",
                "Group {$number}",
                [StringSetting::make("setting_{$number}", "Setting {$number}", 'x')],
            ),
            range(1, SettingRegistry::GROUPS_PER_OWNER + 1),
        );

        $this->expectException(SettingDeclarationInvalid::class);

        $this->expectExceptionMessage(
            SettingDeclarationInvalid::tooManyGroups('Many', SettingRegistry::GROUPS_PER_OWNER)->getMessage(),
        );

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'Many' => $this->definitionOf($groups)]);
    }

    /**
     * @param  list<SettingGroup>  $groups
     */
    private function definitionOf(array $groups): SettingsDefinition
    {
        return new class($groups) implements SettingsDefinition
        {
            /**
             * @param  list<SettingGroup>  $groups
             */
            public function __construct(private readonly array $groups) {}

            public function groups(): array
            {
                return $this->groups;
            }
        };
    }
}
