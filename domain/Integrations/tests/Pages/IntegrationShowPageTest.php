<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Http\IntegrationFormFactory;
use Domain\Integrations\Http\Pages\IntegrationShowPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;

#[Tests(IntegrationShowPage::class)]
final class IntegrationShowPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_waiting_account_shows_the_line_that_connects_it(): void
    {
        $account = $this->waitingAccount($this->actor());
        $code = $this->codeOf($account->id);

        $this->get("/integrations/{$account->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('integrations/Index')
            ->where('selectedKey', $account->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.state.label', IntegrationAccountStatus::Waiting->label())
            ->where('reader.fields.0.value', fn (string $line) => str_contains($line, $code))
            ->where('reader.secondaryActions.0.label', IntegrationFormFactory::DISCONNECT));
    }

    public function test_a_connected_account_shows_its_login_and_its_imports(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();
        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $data = CreateRepositoryImportData::from(['repository' => self::READABLE_REPOSITORY]);
        $this->dispatch(new CreateRepositoryImportCommand($actor->getKey(), $account->id, $data));

        $this->get("/integrations/{$account->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.state.label', IntegrationAccountStatus::Connected->label())
            ->where('reader.fields.0.value', self::FAKE_LOGIN)
            ->where('reader.primaryActions.0.label', IntegrationFormFactory::CLONE)
            ->where('reader.sections.0.title', 'Imports')
            ->where('reader.sections.0.lines.0.text', self::READABLE_REPOSITORY)
            ->where('reader.sections.0.lines.0.note', 'waiting'));
    }

    public function test_an_unknown_account_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/integrations/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }
}
