<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Enums\SentryPlace;
use Domain\Integrations\Http\Dialogs\SentryAddressDialog;
use Domain\Integrations\Http\Dialogs\SentryDialog;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SentryDialog::class)]
final class SentryDialogTest extends EngineTestCase
{
    public function test_it_offers_the_sentry_of_sentry_io_and_one_on_a_server_of_ones_own(): void
    {
        $this->actor();

        $address = DialogReferenceData::to(SentryAddressDialog::class)->key;

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(SentryDialog::class), fn (
            AssertableInertia $page,
        ) => $page
            ->has('dialog.choice.layout.options', 2)
            ->where('dialog.choice.layout.options.0.dialog.key', $address)
            ->where('dialog.choice.layout.options.0.dialog.recordId', SentryPlace::Cloud->value)
            ->where('dialog.choice.layout.options.1.dialog.recordId', SentryPlace::Server->value));
    }
}
