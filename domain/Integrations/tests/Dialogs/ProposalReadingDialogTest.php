<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Dialogs\ProposalReadingDialog;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProposalReadingDialog::class)]
final class ProposalReadingDialogTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_it_shows_the_address_and_where_it_is_read_without_sending_anything_there(): void
    {
        Http::fake();

        $this->startProposing();

        $this->propose([
            'name' => 'Forecasts',
            'openapi' => null,
            'mcpUrl' => self::SERVER_URL,
        ])->assertHasNoErrors();

        $draft = ServiceDraftData::ofProposal(IntegrationProposal::query()->sole());

        $this->drafts()->keep($draft);

        $dialog = DialogReferenceData::forRecord(ProposalReadingDialog::class, $draft->id);
        $status = __('integrations.proposal_reading.status', ['host' => 'tools.weather.example']);
        $readHref = route('integrations.services.read-proposed', $draft->id);

        $this->assertDialog(route('integrations.index'), $dialog, static fn (AssertableInertia $page) => $page
            ->where('dialog.readingForm.address', self::SERVER_URL)
            ->where('dialog.readingForm.status', $status)
            ->where('dialog.readingForm.readHref', $readHref));

        Http::assertNothingSent();
    }
}
