<?php

declare(strict_types=1);

namespace Tests\Integrations;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Models\User;
use Domain\Integrations\Http\Pages\IntegrationsIndexPage;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(IntegrationsIndexPage::class)]
final class IntegrationsOfOwnerTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_owner_of_the_journal_sees_every_user_s_accounts_with_whose_they_are(): void
    {
        $other = $this->newActor();
        $owner = $this->actor();
        $foreignAccount = $this->waitingAccount($other);
        $viewerAccount = $this->waitingAccount($owner);

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $line = __('integrations.account_list_item.line', [
            'recipient' => $this->app->make(ActorNameReader::class)->nameOf($other->actorId()),
            'state' => IntegrationAccount::query()->findOrFail($foreignAccount->id)->readiness()->label(),
        ]);

        $this->get('/integrations')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.total', 2)
            ->where('results.sections.1.label', 'Added')
            ->where('results.items.2.key', $viewerAccount->id)
            ->where('results.items.3.key', $foreignAccount->id)
            ->where('results.items.3.line', $line));
    }
}
