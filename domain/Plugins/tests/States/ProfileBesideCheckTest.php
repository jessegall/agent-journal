<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\States;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\HookDecision;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\States\PluginCheckState;
use Domain\Plugins\Tests\Support\DrivesEditingAgent;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsStateEventDelivery;

#[RequiresOptionalDomain(ProfilesDomain::class)]
#[TestSubject(PluginCheckState::class)]
final class ProfileBesideCheckTest extends EngineTestCase
{
    use DrivesEditingAgent;
    use RecordsStateEventDelivery;
    use SeedsAccounts;
    use SeedsImportedReleases;
    use SeedsProfiles;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->actor();
        $this->owner = $this->journalOwner();
        $this->agent = $this->agentActor();
        $this->useImportedReleases($this->owner->actorId());
        $this->release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run'], [
            'checks' => [['id' => 'style', 'paths' => ['src/**/*.php']]],
        ]);

        $this->choice = $this->switchedOn($this->owner, $this->release, self::PROJECT);
        $this->choice = $this->choiceWithSettings($this->owner, $this->choice, [], CheckRuns::AfterEdits);

        $this->workIn(self::PROJECT, $this->choice->checkoutId);
    }

    public function test_a_running_check_never_holds_a_stop_and_the_profile_still_holds_it_to_its_requirements(): void
    {
        $this->edit('src/One.php');

        $this->assertSame(HookDecision::Neutral, $this->stop()->decision);

        $profile = $this->profile(['requirements' => [['name' => 'Tests', 'command' => 'composer test']]]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $this->agent->actorId()));
        $this->edit('src/Two.php');

        $this->assertSame(HookDecision::Deny, $this->stop()->decision);
    }
}
