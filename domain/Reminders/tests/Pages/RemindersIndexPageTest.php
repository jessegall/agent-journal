<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Http\Pages\RemindersIndexPage;
use Domain\Reminders\RemindersApi;
use Domain\Reminders\Resources\ReminderResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(RemindersIndexPage::class)]
final class RemindersIndexPageTest extends EngineTestCase
{
    public function test_the_reminders_show_newest_number_first(): void
    {
        $this->reminder();

        $newest = $this->reminder();

        $this->get('/reminders')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Reminders')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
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
