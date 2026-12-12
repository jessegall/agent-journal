<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Listeners;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Events\ProfileRequirementsFailed;
use Domain\Profiles\Listeners\NotifyProfileOwner;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Support\Facades\DB;

#[Tests(NotifyProfileOwner::class)]
final class NotifyProfileOwnerTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_owner_of_the_profile_gets_one_notification_that_names_the_requirements(): void
    {
        $owner = $this->actor();
        $profile = $this->profile();
        $agent = $this->agentActor();
        $event = new ProfileRequirementsFailed($profile->id, $profile->number, $agent->getKey(), ['Tests', 'Style']);

        $this->asActor($agent, fn () => $this->app->make(NotifyProfileOwner::class)->handle($event));

        $this->assertDatabaseCount('notifications', 1);

        $text = DB::table('notifications')->where('recipient', $owner->getKey())->value('text');
        $this->assertStringContainsString($profile->name, $text);
        $this->assertStringContainsString('Tests', $text);
        $this->assertStringContainsString('Style', $text);
    }
}
