<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Engine\Drivers\Enums\ToolType;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Support\ProfileWebAccess;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileWebAccess::class)]
final class ProfileWebAccessTest extends EngineTestCase
{
    use SeedsProfiles;

    private const string MIGRATION =
        'domain/Profiles/database/migrations/2027_01_20_100000_let_reading_profiles_open_web_pages.php';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_an_agent_opens_web_pages_unless_its_profile_leaves_them_out(): void
    {
        $this->assertTrue($this->allowsWebTo([]));
        $this->assertTrue($this->allowsWebTo([ToolType::Read, ToolType::Web]));
        $this->assertFalse($this->allowsWebTo([ToolType::Read]));
    }

    public function test_an_actor_on_no_profile_opens_web_pages(): void
    {
        $this->assertTrue($this->web()->allowsWeb(Str::ulid()->toString()));
    }

    public function test_every_profile_that_read_keeps_the_web_except_the_one_that_reviews_plugins(): void
    {
        $reading = ['access' => ['tools' => ['read', 'write']]];

        $worker = $this->profile($reading);
        $reviewer = $this->hiddenProfile('plugins.reviewer', $reading);
        $editor = $this->hiddenProfile('scripts.script-editor', ['access' => ['tools' => ['read']]]);
        $everything = $this->profile();
        $writer = $this->profile(['access' => ['tools' => ['write']]]);

        $migration = require base_path(self::MIGRATION);

        $migration->up();
        $migration->up();

        $this->assertSame([ToolType::Read, ToolType::Write, ToolType::Web], self::toolsOf($worker->id));
        $this->assertSame([ToolType::Read, ToolType::Write], self::toolsOf($reviewer->id));
        $this->assertSame([ToolType::Read, ToolType::Web], self::toolsOf($editor->id));
        $this->assertSame([], self::toolsOf($everything->id));
        $this->assertSame([ToolType::Write], self::toolsOf($writer->id));

        $migration->down();

        $this->assertSame([ToolType::Read, ToolType::Write], self::toolsOf($worker->id));
    }

    /**
     * The tools the profile allows, as they are stored.
     *
     * @param  string  $profileId
     * @return list<ToolType>
     */
    private static function toolsOf(string $profileId): array
    {
        return Profile::query()->findOrFail($profileId)->access->tools;
    }

    /**
     * Whether a new agent on a profile with the tools opens web pages.
     *
     * @param  list<ToolType>  $tools
     * @return bool
     */
    private function allowsWebTo(array $tools): bool
    {
        $agent = $this->agentActor();
        $access = ProfileAccessData::from(['tools' => $tools]);

        $this->dispatch(new AddProfileAgentCommand($this->profile(['access' => $access])->id, $agent->actorId()));

        return $this->web()->allowsWeb($agent->actorId());
    }

    private function web(): ProfileWebAccess
    {
        return $this->app->make(ProfileWebAccess::class);
    }
}
