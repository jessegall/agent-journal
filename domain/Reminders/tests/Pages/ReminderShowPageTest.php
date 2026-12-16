<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Http\Pages\ReminderShowPage;
use Domain\Reminders\RemindersApi;
use Domain\Reminders\Resources\ReminderResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(ReminderShowPage::class)]
final class ReminderShowPageTest extends EngineTestCase
{
    public function test_the_reminder_shows_beside_the_list(): void
    {
        $reminder = $this->reminder();

        $this->get("/reminders/{$reminder->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $reminder->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.subtitle', 'Check the release')
            ->where('reader.menu.groups.0.items.0.label', __('reminders.actions.mark_done')));
    }

    public function test_an_unknown_reminder_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/reminders/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function reminder(): ReminderResource
    {
        $this->actor();

        return $this->domain(RemindersApi::class)->create(CreateReminderData::from([
            'title' => 'Check the release',
            'dueAt' => CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
        ]));
    }
}
