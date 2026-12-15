<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Settings\SetupsIndexPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(SetupsIndexPage::class)]
final class SetupsIndexPageTest extends EngineTestCase
{
    public function test_a_setup_never_started_offers_start(): void
    {
        $this->actor();

        $this->get(route('settings.setups'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('results.items.0.key', 'welcome')
            ->where('results.items.0.mark', null)
            ->where('results.items.0.contextMenu', 'setup/welcome')
            ->where('results.items.0.actions.0.href', route('setup.connect'))
            ->has('results.items.0.actions', 1));
    }

    public function test_a_skipped_setup_offers_start_and_restart(): void
    {
        $actorId = $this->actor()->getKey();
        $data = new RecordSetupProgressData(SetupRunChange::Skip, 1);

        $this->dispatch(new RecordSetupProgressCommand('welcome', $data));

        $this->get(route('settings.setups'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.mark', 'ended')
            ->where('results.items.0.actions.1.method', 'post')
            ->where('results.items.0.actions.1.href', route('setups.update', [
                'setup' => 'welcome',
                'change' => SetupRunChange::Restart->value,
            ]))
            ->has('results.items.0.actions', 2));
    }
}
