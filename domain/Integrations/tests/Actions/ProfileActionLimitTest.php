<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Actions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\ProfileActionLimit;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\OffersActions;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\Profiles\Contracts\AgentAccessReader;
use Domain\Profiles\Dto\AgentAccess;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileActionLimit::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class ProfileActionLimitTest extends EngineTestCase
{
    use OffersActions;
    use SeedsServices;

    private IntegrationAccount $account;

    /**
     * An integration with an action that reads and one that changes.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();

        $this->account = $this->weatherAccount($this->newActor());
    }

    public function test_every_profile_that_holds_the_agent_closes_by_itself(): void
    {
        $reads = $this->profileNaming('forecast');
        $writes = $this->profileNaming('createAlert');

        $this->assertSame(['forecast'], $this->keptUnder([$reads], isOnProfile: true));
        $this->assertSame([], $this->keptUnder([$reads, $writes], isOnProfile: true));
    }

    public function test_an_agent_without_a_profile_is_held_by_that_of_the_agent_above_it(): void
    {
        $this->assertSame(['forecast'], $this->keptUnder([$this->profileNaming('forecast')], isOnProfile: false));
        $this->assertSame(['forecast', 'createAlert'], $this->keptUnder([], isOnProfile: false));
    }

    /**
     * A profile that lets its agents do that action of the integration alone.
     */
    private function profileNaming(string $key): Profile
    {
        $id = $this->offer($this->newActor(), prepares: [$this->nameOf($this->account, $key)]);

        return Profile::query()->findOrFail($id);
    }

    /**
     * The keys of the actions an agent held by the profiles keeps.
     *
     * @param  list<Profile>  $profiles
     * @param  bool  $isOnProfile
     * @return list<string>
     */
    private function keptUnder(array $profiles, bool $isOnProfile): array
    {
        $reader = $this->createStub(AgentAccessReader::class);

        $reader->method('lineAccessOf')->willReturn(new AgentAccess($profiles, $isOnProfile));

        $kept = new ProfileActionLimit($reader)->keep(
            'the agent',
            $this->serviceOf($this->account)->offersAllowedOutright(),
        );

        return array_map(static fn (OfferedAction $offer): string => $offer->action->key, $kept);
    }
}
