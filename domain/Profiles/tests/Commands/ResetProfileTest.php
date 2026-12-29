<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Domains\Data\ShippedPartsData;
use App\Engine\Domains\Exceptions\ShippedRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Commands\ResetProfile\ResetProfileCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\ShipsProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResetProfileCommand::class)]
final class ResetProfileTest extends EngineTestCase
{
    use SeedsAccounts;
    use ShipsProfiles;

    public function test_a_changed_profile_gets_the_shipped_brief_again(): void
    {
        $this->actingOwner();

        $profile = $this->reviewer();
        $brief = $profile->brief;

        $this->assertSame([], $profile->changedParts());

        $this->rewrite($profile, 'Mine.');

        $this->assertSame(['brief'], Profile::query()->findOrFail($profile->id)->changedParts());

        $this->dispatch(new ResetProfileCommand($profile->id, ShippedPartsData::new(['brief'])));

        $reset = Profile::query()->findOrFail($profile->id);

        $this->assertSame($brief, $reset->brief);
        $this->assertSame([], $reset->changedParts());
    }

    public function test_an_agent_neither_changes_nor_resets_a_shipped_profile(): void
    {
        $this->actingOwner();

        $profile = $this->reviewer();
        $agent = $this->agentActor();
        $reset = new ResetProfileCommand($profile->id, ShippedPartsData::new(['brief']));

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->rewrite($profile, 'Mine.')),
            ShippedRefused::class,
        );
        $this->assertThrows(fn () => $this->asActor($agent, fn () => $this->dispatch($reset)), ShippedRefused::class);
    }
}
