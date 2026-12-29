<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Profiles\Commands\WriteShippedProfile\WriteShippedProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Events\ProfileShippedPartsChanged;
use Domain\Profiles\Models\Profile;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteShippedProfileCommand::class)]
final class WriteShippedProfileTest extends EngineTestCase
{
    public function test_a_shipped_profile_is_written_once_and_follows_its_text_from_then_on(): void
    {
        $this->actor();

        $this->dispatch(new WriteShippedProfileCommand('trial', $this->trial('Read the map.')));

        $written = Profile::query()->shippedAs('trial')->sole();

        $this->recordEvents();

        $this->dispatch(new WriteShippedProfileCommand('trial', $this->trial('Read the map.')));
        $this->assertNotRaised(ProfileShippedPartsChanged::class);

        $this->dispatch(new WriteShippedProfileCommand('trial', $this->trial('Read the route.')));
        $this->assertRaised(ProfileShippedPartsChanged::class);

        $changed = Profile::query()->shippedAs('trial')->sole();

        $this->assertSame($written->id, $changed->id);
        $this->assertSame('Read the route.', $changed->brief);
    }

    /**
     * The shipped profile as its text says it, with the brief.
     */
    private function trial(string $brief): CreateProfileData
    {
        return CreateProfileData::new(
            name: 'Trial',
            driver: new ClaudeAccountProvider(),
            model: 'sonnet',
            brief: $brief,
        );
    }
}
