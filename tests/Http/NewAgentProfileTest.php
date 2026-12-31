<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Drivers\Accounts\Events\AccountListEvent;
use App\Http\Live\LiveGroup;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Http\Extensions\NewAgentProfile;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(NewAgentProfile::class)]
final class NewAgentProfileTest extends EngineTestCase
{
    use ReadsLiveEvents;

    public function test_the_profiles_of_a_new_chat_are_read_again_after_a_change_of_the_accounts(): void
    {
        $this->actor();

        $listened = $this->liveEventsOf('/chats/new', 'choiceOptions');

        $this->assertContains(LiveGroup::nameOf(AccountListEvent::class), $listened);
        $this->assertContains(LiveGroup::nameOf(ProfileEvent::class), $listened);
    }
}
