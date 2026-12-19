<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Pages\AddIntegrationPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddIntegrationPage::class)]
final class AddIntegrationPageTest extends EngineTestCase
{
    public function test_each_service_is_a_card_that_starts_connecting_it(): void
    {
        $this->actor();

        $linear = route('integrations.token', ['provider' => 'linear']);

        $this->get(route('integrations.add'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dialog/Index')
            ->where('dialog.title', __('integrations.actions.label'))
            ->where('dialog.closeHref', route('integrations.index'))
            ->where('body.owner', null)
            ->where('body.path', 'components/dialog/DialogChoice')
            ->has('choice.options', 2)
            ->where('choice.options.0.href', route('projects.add.github'))
            ->where('choice.options.1.href', $linear));
    }
}
