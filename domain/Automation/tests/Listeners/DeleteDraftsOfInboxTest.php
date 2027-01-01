<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Listeners;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Records\RecordReference;
use Domain\Automation\Listeners\DeleteDraftsOfInbox;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteDraftsOfInbox::class)]
final class DeleteDraftsOfInboxTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_the_drafts_of_a_deleted_chat_go_and_those_of_another_chat_stay(): void
    {
        $this->instance(DockerService::class, new SeenDocker());

        [, $home, $user] = $this->workingHome();

        foreach (range(1, 3) as $ignored) {
            $this->draftIn(RecordReference::to(Inbox::class, $home)->toText());
        }

        $kept = $this->draftIn(RecordReference::to(Inbox::class, $this->chatOf($user))->toText());

        $queries = $this->queriesOn('automation_drafts', fn (): mixed => $this->dispatch(new DeleteInboxCommand($home)));
        $deletes = array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'delete'));

        $this->assertCount(1, $deletes);

        $this->assertSame([$kept->id], AutomationDraft::query()->pluck('id')->all());
    }
}
