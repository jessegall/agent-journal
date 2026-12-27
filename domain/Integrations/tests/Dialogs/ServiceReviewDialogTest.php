<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Exceptions\ActionUnavailable;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Http\Dialogs\ServiceReviewDialog;
use Domain\Integrations\Tests\Support\SeedsServices;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ServiceReviewDialog::class)]
final class ServiceReviewDialogTest extends EngineTestCase
{
    use SeedsServices;

    public function test_it_lists_what_the_service_can_do_and_why_something_cannot_be_done(): void
    {
        $this->actor();

        $draft = $this->weatherDraft($this->weatherSpecification());

        $this->drafts()->keep($draft);

        $dialog = DialogReferenceData::forRecord(ServiceReviewDialog::class, $draft->id);
        $address = route('integrations.index');

        $this->assertDialog($address, $dialog, static fn (AssertableInertia $page) => $page
            ->where('dialog.reviewForm.name', 'Weather')
            ->where('dialog.reviewForm.address', self::WEATHER_URL)
            ->missing('dialog.listing'));

        $this->assertDialog($address, $dialog, static fn (AssertableInertia $page) => $page
            ->has('dialog.listing.items', 3)
            ->where('dialog.listing.items.2.key', 'upload')
            ->where('dialog.listing.items.2.reason', ActionUnavailable::body()->getMessage()), only: 'listing');
    }

    public function test_the_service_of_someone_else_is_not_shown(): void
    {
        $this->actor();

        $draft = $this->weatherDraft($this->weatherSpecification());

        $drafts = $this->drafts();

        $drafts->keep($draft);

        $this->assertThrows(
            fn () => $this->asActor($this->newActor(), static fn () => $drafts->get($draft->id)),
            ServiceDraftRefused::class,
        );
    }
}
