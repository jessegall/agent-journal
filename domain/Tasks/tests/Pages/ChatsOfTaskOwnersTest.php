<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\FillsListPages;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(TasksIndexPage::class)]
final class ChatsOfTaskOwnersTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use FillsListPages;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_list_the_filter_and_the_form_read_the_chats_of_the_owners_once(): void
    {
        Queue::fake();

        $user = $this->actor();
        $agent = $this->agentActor();

        $this->openInbox('Talk', [$user, $agent]);

        $data = CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.', holder: new Some($agent->actorId()));

        $this->dispatch(new CreateTaskCommand($data));

        $reads = $this->queriesOn('inboxes', fn (): mixed => $this->get('/tasks')->assertOk());

        $memberReads = array_filter($reads, static fn (string $sql): bool => str_contains($sql, 'selected_members'));

        $this->assertCount(1, $memberReads);
    }
}
