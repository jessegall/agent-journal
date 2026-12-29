<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Http;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Http\Extensions\NewAgentProfile;
use Domain\Profiles\Tests\Support\SeedsOwnProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewAgentProfile::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class NewAgentProfileTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsOwnProfiles;

    public function test_an_option_brings_the_model_and_effort_of_the_driver_the_user_has(): void
    {
        $profile = $this->profile();

        $this->heldAccount(new CodexAccountProvider(), 'Work');

        $option = $this->app->make(NewAgentProfile::class)->offer()->options[0];

        $this->assertSame('codex', $option->driver->get());
        $this->assertSame($profile->choices[1]->model, $option->model->get());
        $this->assertSame('Codex', $option->mark->get()->label);
    }

    public function test_an_option_without_a_driver_has_only_its_name(): void
    {
        $this->profile();

        $option = $this->app->make(NewAgentProfile::class)->offer()->options[0];

        $this->assertSame('Worker', $option->label);
        $this->assertTrue($option->driver->isEmpty());
        $this->assertTrue($option->mark->isEmpty());
    }
}
