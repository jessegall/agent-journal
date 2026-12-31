<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\States\Enums\ToolRuleType;
use App\Models\User;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\PluginProfileSource;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Shipping\ShippedProfiles;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PluginProfileSource::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class PluginProfileSourceTest extends EngineTestCase
{
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string KEY = 'plugin:imported:cleaner';

    private const array PERMISSIONS = ['project.read', 'tools.run', 'skills.publish', 'profiles.publish'];

    private const array FIELDS = [
        'manifestVersion' => 2,
        'tools' => [[
            'id' => 'next',
            'title' => 'Next',
            'description' => 'Gives the next one.',
            'input' => [
                'type' => 'object',
                'properties' => [],
            ],
            'runs' => 'now',
            'command' => ['sh', 'tools/next.sh'],
        ]],
        'profiles' => [[
            'key' => 'cleaner',
            'name' => 'Cleaner',
            'description' => 'Repairs findings.',
            'skills' => ['skills/imported.md'],
            'tools' => ['next'],
            'may' => ['files.read', 'files.edit', 'git.commit'],
        ]],
    ];

    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->journalOwner();

        $this->useImportedReleases($this->owner->actorId());
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_a_plugin_brings_its_profile_the_moment_it_goes_on_and_takes_it_back_when_it_goes_off(): void
    {
        $release = $this->approvedImport($this->owner, '1.0.0', self::PERMISSIONS, self::FIELDS);
        $choice = $this->switchedOn($this->owner, $release, self::PROJECT);

        $profile = Profile::query()->shippedAs(self::KEY)->firstOrFail();
        $access = $profile->access;

        $this->assertSame('Cleaner', $profile->name);
        $this->assertTrue($this->app->make(ShippedProfiles::class)->broughtByOf($profile)->isDefined());
        $this->actingAs($this->owner)->get("/profiles/{$profile->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('profile.top.origin.mark', 'plugin'));
        $this->assertSame([ToolType::Skill, ToolType::Read, ToolType::Write, ToolType::Shell], $access->tools);
        $this->assertSame(['imported_next'], $access->journalTools);
        $this->assertContains(ToolRuleType::AllowedCommands, array_column($access->toolRules(), 'type'));

        $command = new SwitchPluginOffCommand($release->pluginId, self::PROJECT, $choice->grantRevision);

        $this->asActor($this->owner, fn () => $this->dispatch($command));

        $this->assertFalse(Profile::query()->shippedAs(self::KEY)->exists());
    }

    public function test_a_profile_without_the_permission_to_bring_one_is_refused(): void
    {
        $this->expectException(PluginRefused::class);

        $this->approvedImport($this->owner, '1.0.0', ['project.read', 'tools.run', 'skills.publish'], self::FIELDS);
    }
}
