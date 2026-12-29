<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Profiles\Commands\KeepProfileValues\KeepProfileValuesCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\ShipsProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepProfileValuesCommand::class)]
final class KeepProfileValuesTest extends EngineTestCase
{
    use ShipsProfiles;

    public function test_a_new_version_leaves_the_users_brief_and_is_answered_once(): void
    {
        $this->actingOwner();

        $profile = $this->ship('First.');

        $this->rewrite($profile, 'Mine.');
        $this->ship('Second.');

        $this->assertSame(['brief'], Profile::query()->findOrFail($profile->id)->partsWithNewVersion());

        $this->dispatch(new KeepProfileValuesCommand($profile->id, ShippedPartsData::new(['brief'])));

        $kept = $this->ship('Second.');

        $this->assertSame('Mine.', $kept->brief);
        $this->assertSame([], $kept->partsWithNewVersion());
    }
}
