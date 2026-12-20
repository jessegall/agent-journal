<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Pages;

use App\Http\Data\DialogReferenceData;
use Carbon\CarbonImmutable;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Http\Pages\ReminderShowPage;
use Domain\Reminders\Resources\ReminderResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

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
            ->where('reader.title', 'Check the release')
            ->where('reader.meta', __('reminders.from_reminder.title', ['number' => $reminder->number]))
            ->where('reader.fields.1.value', '2026-12-11T09:00:00+00:00')
            ->where('reader.fields.1.isTime', true)
            ->where('reader.menu.groups.0.items.0.label', __('reminders.actions.mark_done')));
    }

    public function test_snooze_moves_the_reminder_an_hour_from_now(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-11T10:00:00+00:00'));

        $reminder = $this->reminder();
        $snooze = $this->actionLabelled($reminder->id, __('reminders.actions.snooze'));

        $this->from("/reminders/{$reminder->id}")->post($snooze['action']['page']['href']);

        $this->assertDatabaseHas('reminders', [
            'id' => $reminder->id,
            'due_at' => CarbonImmutable::parse('2026-12-11T11:00:00'),
        ]);
    }

    public function test_the_due_form_changes_when_the_reminder_is_due(): void
    {
        $reminder = $this->reminder();
        $forms = $this->get("/reminders/{$reminder->id}")->inertiaProps('reader.menu.forms');

        $due = array_find(
            $forms,
            static fn (array $form): bool => $form['dialog']['key'] === DialogReferenceData::to(
                UpdateReminderCommand::class,
            )->key,
        );

        $this->assertSame('2026-12-11T09:00:00+00:00', $due['fields'][0]['value']);

        $this->from("/reminders/{$reminder->id}")->post($due['url'], ['dueAt' => '2026-12-12T09:30:00+01:00']);

        $this->assertDatabaseHas('reminders', [
            'id' => $reminder->id,
            'due_at' => CarbonImmutable::parse('2026-12-12T08:30:00'),
        ]);
    }

    public function test_an_unknown_reminder_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/reminders/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    /**
     * The menu item of the reminder's reader with the label.
     *
     * @param  string  $reminderId
     * @param  string  $label
     * @return array<string, mixed>
     */
    private function actionLabelled(string $reminderId, string $label): array
    {
        $groups = $this->get("/reminders/{$reminderId}")->inertiaProps('reader.menu.groups');
        $items = array_merge(...array_column($groups, 'items'));

        return array_find($items, static fn (array $item): bool => $item['label'] === $label);
    }

    /**
     * @return ReminderResource
     */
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
