<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Http\Dialogs\ServiceSourceDialog;
use Domain\Integrations\Tests\Support\SeedsServices;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ServiceSourceDialog::class)]
final class ServiceSourceDialogTest extends EngineTestCase
{
    use SeedsServices;

    public function test_it_asks_for_a_specification_or_for_the_address_of_a_server(): void
    {
        $this->actor();

        foreach (IntegrationSource::cases() as $source) {
            $dialog = DialogReferenceData::forRecord(ServiceSourceDialog::class, $source->value);

            $this->assertDialog(route('integrations.index'), $dialog, static fn (AssertableInertia $page) => $page
                ->where('dialog.sourceForm.takesSpecification', $source->is(IntegrationSource::OpenApi))
                ->where('dialog.sourceForm.readHref', route('integrations.services.read', $source->value)));
        }
    }

    public function test_opened_for_an_account_it_reads_that_service_again(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $dialog = DialogReferenceData::forRecord(ServiceSourceDialog::class, $account->id);

        $address = route('integrations.services.read', [
            'source' => 'openapi',
            'integration' => $account->id,
        ]);

        $this->assertDialog(route('integrations.index'), $dialog, static fn (AssertableInertia $page) => $page
            ->where('dialog.sourceForm.readHref', $address));
    }
}
