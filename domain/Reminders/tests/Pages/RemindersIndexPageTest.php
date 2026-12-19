<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Carbon\CarbonImmutable;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Http\Pages\RemindersIndexPage;
use Domain\Reminders\Resources\ReminderResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(RemindersIndexPage::class)]
final class RemindersIndexPageTest extends EngineTestCase
{
    public function test_the_page_offers_a_new_reminder_action_and_its_creation_form(): void
    {
        $this->actor();

        $this->get('/reminders')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', __('reminders.actions.label'))
            ->where('landing.ways.0.line', __('reminders.landing.way_line'))
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(CreateReminderCommand::class)->key)
            ->where('frame.forms.0.dialog.key', DialogReferenceData::to(CreateReminderCommand::class)->key)
            ->where('frame.forms.0.url', ReaderActionAddress::withoutRecord(CreateReminderCommand::class))
            ->where('frame.forms.0.fields.0.name', 'title')
            ->where('frame.forms.0.fields.1.name', 'dueAt'));
    }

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

        return $this->dispatch(
            new CreateReminderCommand(
                CreateReminderData::new(
                    title: 'Check the release',
                    dueAt: CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
                ),
            ),
        );
    }
}
