<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use Domain\Chat\ChatDomain;
use Domain\Toolkits\Http\Extensions\NewAgentImage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(NewAgentImage::class)]
final class NewAgentImageTest extends EngineTestCase
{
    public function test_a_new_chat_offers_the_image_after_the_profile(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('form.choices', 2)
            ->where('form.choices.1.key', 'image')
            ->where('form.choices.1.label', __('toolkits.new_agent_image.label')));
    }

    public function test_chat_stays_when_toolkits_and_profiles_are_off(): void
    {
        $this->actor();

        foreach (['profiles', 'toolkits'] as $domain) {
            $this->dispatch(new UpdateDomainSwitchCommand($domain, UpdateDomainSwitchData::new(false)));
        }

        $this->restartDomains();

        $this->assertTrue($this->app->make(DomainRegistry::class)->runs(ChatDomain::class));

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page->has('form.choices', 0));
    }
}
