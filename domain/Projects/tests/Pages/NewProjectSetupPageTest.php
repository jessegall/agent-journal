<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use Domain\Projects\Http\Pages\Setups\NewProjectSetupPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewProjectSetupPage::class)]
final class NewProjectSetupPageTest extends EngineTestCase
{
    public function test_the_setup_step_asks_a_name_and_goes_on_to_the_connected_step(): void
    {
        $this->actor();

        $this->get(route('setup.connect.new'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/NewProject')
            ->where('layout.title', __('projects.pages.setups.new.title'))
            ->where('layout.primary.label', __('projects.pages.setups.new.create_label'))
            ->where('createHref', route('projects.new.store'))
            ->where('createdStep.href', route('setup.connected', absolute: false))
            ->etc());
    }
}
