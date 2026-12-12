<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Http\Pages\RemindersIndexPage;
use Domain\Reminders\RemindersStore;
use Domain\Reminders\Resources\ReminderResource;
use Inertia\Testing\AssertableInertia;

#[Tests(RemindersIndexPage::class)]
final class RemindersIndexPageTest extends EngineTestCase
{
    public function test_the_reminders_show_newest_number_first(): void
    {
        $this->reminder();
        $newest = $this->reminder();

        $this->get('/reminders')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('reminders/Index')
            ->where('frame.title', 'Reminders')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function reminder(): ReminderResource
    {
        $this->actor();

        return $this->domain(RemindersStore::class)->create(CreateReminderData::from([
            'title' => 'Check the release',
            'dueAt' => CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
        ]));
    }
}
