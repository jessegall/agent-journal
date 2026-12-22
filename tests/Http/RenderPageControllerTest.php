<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\RenderPageController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

/**
 * A page opened from another one comes without the props both have, and is whole again with those of the page shown.
 */
#[EngineTest(RenderPageController::class)]
final class RenderPageControllerTest extends EngineTestCase
{
    use SeedsProfiles;

    /**
     * The name of the prop that says what was left out.
     */
    private const string KEPT_PROPS = 'keptProps';

    public function test_a_task_opened_from_the_list_leaves_the_list_out(): void
    {
        $this->actor();

        $task = route('tasks.show', $this->taskId('First'));
        $list = route('tasks.index');

        $this->assertContains('results', $this->assertWholeFrom($list, $task));
        $this->assertContains('results', $this->assertWholeFrom($task, $list));
        $this->assertContains('results', $this->assertWholeFrom($task, route('tasks.show', $this->taskId('Second'))));
    }

    public function test_the_panels_of_a_chat_leave_its_conversation_out(): void
    {
        $actor = $this->actor();

        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor])->id;
        $chat = route('chats.show', $chatId);
        $activity = route('chats.activity', $chatId);

        $this->assertContains('entries', $this->assertWholeFrom($chat, $activity));
        $this->assertContains('entries', $this->assertWholeFrom($activity, $chat));
    }

    public function test_another_chat_is_sent_with_its_own_conversation(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create(label: 'First', members: [$actor])->id;
        $second = $inboxes->create(label: 'Second', members: [$actor])->id;

        $haystack = $this->assertWholeFrom(
            route('chats.show', $first),
            route('chats.activity', $second),
        );

        $this->assertNotContains('entries', $haystack);
    }

    public function test_a_tab_of_a_profile_leaves_the_profile_out(): void
    {
        $this->actor();

        $profileId = $this->profile()->id;
        $kept = $this->assertWholeFrom(route('profiles.show', $profileId), route('profiles.scripts', $profileId));

        $this->assertContains('reader', $kept);
        $this->assertContains('results', $kept);
    }

    public function test_a_page_of_another_kind_is_sent_whole(): void
    {
        $this->actor();

        $this->assertSame([], $this->assertWholeFrom(route('tasks.index'), route('profiles.index')));
    }

    public function test_another_filter_reads_the_list_again(): void
    {
        $this->actor();

        $kept = $this->assertWholeFrom(route('tasks.index'), route('tasks.index', ['search' => 'First']));

        $this->assertSame([], $kept);
    }

    public function test_an_address_the_journal_does_not_know_leaves_nothing_out(): void
    {
        $this->actor();

        $headers = [RenderPageController::SHOWN_PAGE_HEADER => '/no-page-lives-here'];
        $props = $this->get(route('tasks.index'), $headers)->inertiaProps();

        $this->assertArrayNotHasKey(self::KEPT_PROPS, $props);
        $this->assertArrayHasKey('results', $props);
    }

    /**
     * Opens the page from the one shown, proves that what it sends and what the shown page has make the whole page, and
     * returns the names of what it left out.
     *
     * @param  string  $shown
     * @param  string  $destination
     * @return list<string>
     */
    private function assertWholeFrom(string $shown, string $destination): array
    {
        $this->freezeSecond();

        $shownProps = $this->get($shown)->inertiaProps();
        $whole = $this->get($destination)->inertiaProps();

        $address = substr($shown, strlen(url('/')));
        $sent = $this->get($destination, [RenderPageController::SHOWN_PAGE_HEADER => $address])->inertiaProps();
        $names = $sent[self::KEPT_PROPS]['names'] ?? [];

        $this->assertSame([], array_intersect($names, array_keys($sent)));

        unset($sent[self::KEPT_PROPS]);

        $this->assertEquals($whole, [...$sent, ...array_intersect_key($shownProps, array_flip($names))]);

        return $names;
    }

    /**
     * A new task, by its id.
     */
    private function taskId(string $title): string
    {
        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: $title)))->id;
    }
}
