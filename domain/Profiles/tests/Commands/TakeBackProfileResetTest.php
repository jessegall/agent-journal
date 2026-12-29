<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Profiles\Commands\ResetProfile\ResetProfileCommand;
use Domain\Profiles\Commands\TakeBackProfileReset\TakeBackProfileResetCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\ShipsProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeBackProfileResetCommand::class)]
final class TakeBackProfileResetTest extends EngineTestCase
{
    use ShipsProfiles;

    public function test_the_brief_a_reset_replaced_comes_back(): void
    {
        $this->actingOwner();

        $profile = $this->reviewer();

        $this->rewrite($profile, 'Mine.');
        $this->dispatch(new ResetProfileCommand($profile->id, ShippedPartsData::new(['brief'])));
        $this->dispatch(new TakeBackProfileResetCommand($profile->id));

        $taken = Profile::query()->findOrFail($profile->id);

        $this->assertSame('Mine.', $taken->brief);
        $this->assertSame(['brief'], $taken->changedParts());
    }
}
