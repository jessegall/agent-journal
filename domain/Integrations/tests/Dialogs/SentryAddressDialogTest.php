<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Enums\SentryPlace;
use Domain\Integrations\Http\Dialogs\SentryAddressDialog;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SentryAddressDialog::class)]
final class SentryAddressDialogTest extends EngineTestCase
{
    #[TestWith([SentryPlace::Cloud, new Some('https://mcp.sentry.dev/mcp')])]
    #[TestWith([SentryPlace::Server, new None()])]
    public function test_the_address_is_filled_in_only_for_the_sentry_of_sentry_io(
        SentryPlace $place,
        Option $given,
    ): void {
        $this->actor();

        $dialog = DialogReferenceData::forRecord(SentryAddressDialog::class, $place->value);

        $this->assertDialog(route('integrations.index'), $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', $place->label())
            ->where('dialog.sourceForm.given', $given->getOrElse(null))
            ->where('dialog.sourceForm.takesSpecification', false)
            ->where('dialog.sourceForm.readHref', route('integrations.sentry.read')));
    }
}
