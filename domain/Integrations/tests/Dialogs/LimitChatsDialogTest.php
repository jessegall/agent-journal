<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\Dialogs\LimitChatsDialog;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(LimitChatsDialog::class)]
final class LimitChatsDialogTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsChatAccounts;

    public function test_it_lists_the_older_chats_and_limits_those_that_stay_ticked(): void
    {
        $this->seedAda();

        $older = [$this->chatOf($this->ada), $this->chatOf($this->ada)];

        $this->seedAsCommand(function () use ($older): void {
            $this->account->setInNewChats($this->ada, ChatAccountAccess::All, followingIds: []);
            $this->account->setInNewChats($this->ada, ChatAccountAccess::Chosen, $older);
        });

        $this->actingAs($this->ada);

        $dialog = DialogReferenceData::forRecord(LimitChatsDialog::class, $this->account->id);
        $page = route('integrations.show', $this->account->id);

        $shown = $this->assertDialog($page, $dialog, static fn (AssertableInertia $page) => $page
            ->has('dialog.limitForm.chats', 2)
            ->where('dialog.limitForm.chats.0.key', $older[1])
            ->where('dialog.limitForm.chats.0.project', null));

        $this->post($shown['limitForm']['storeHref'], ['inboxIds' => [$older[0]]])->assertRedirect();

        $kept = ChatAccount::query()->forAccount($this->account->id)->unchosen()->sole();

        $this->assertSame($older[1], $kept->inbox_id);
    }

    public function test_a_full_dialog_lists_project_names_with_one_lookup_of_the_chats_projects(): void
    {
        $this->seedAda();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Webshop')));
        $this->seedOlderChats([], new Some($project->id));
        $this->actingAs($this->ada);

        $dialog = DialogReferenceData::forRecord(LimitChatsDialog::class, $this->account->id);
        $address = route('integrations.show', $this->account->id);
        $read = fn () => $this->assertDialog($address, $dialog, static fn (AssertableInertia $page) => $page
            ->has('dialog.limitForm.chats', 100)
            ->where('dialog.limitForm.chats.0.project', 'Webshop')
            ->where('dialog.limitForm.chats.99.project', 'Webshop'));

        $this->assertCount(1, $this->queriesOn('chat_projects', $read));
    }

    public function test_a_full_dialog_checks_shared_members_once_without_a_large_member_query(): void
    {
        $this->seedAda();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Webshop')));
        $driverAccount = $this->codexAccount('Team');
        $otherActorIds = array_map(fn (): string => $this->agentOn($driverAccount)->actorId, range(1, 5));
        $this->seedOlderChats($otherActorIds);
        $this->actingAs($this->ada);

        $working = $this->mock(WorkingProjectReader::class);
        $working->shouldReceive('projectOf')->with($this->ada->actorId())->once()->andReturn(new None());
        $working->shouldReceive('projectOf')->with($otherActorIds[0])->once()
            ->andReturn(new Some($project->id));

        $dialog = DialogReferenceData::forRecord(LimitChatsDialog::class, $this->account->id);
        $address = route('integrations.show', $this->account->id);
        $read = fn () => $this->assertDialog($address, $dialog, static fn (AssertableInertia $page) => $page
            ->has('dialog.limitForm.chats', 100)
            ->where('dialog.limitForm.chats.0.project', 'Webshop')
            ->where('dialog.limitForm.chats.99.project', 'Webshop'));
        $queries = $this->queriesOn('inbox_members', $read);
        $members = array_filter($queries, str_starts_with(?, 'select "id", "inbox_id", "actor_id"'));

        $this->assertCount(2, $members, implode("\n", $queries));
    }

    /**
     * Adds a full dialog of older chats with the same members and project selection.
     *
     * @param  list<string>  $otherActorIds
     * @param  Option<string>  $projectId
     */
    #[WritesRecords('a full dialog of older chats, more than the commands can make in a test')]
    private function seedOlderChats(array $otherActorIds, Option $projectId = new None()): void
    {
        $chats = [];
        $members = [];
        $projects = [];
        $accounts = [];
        $actorId = $this->ada->actorId();
        $time = now();

        foreach (range(1, 100) as $number) {
            $id = strtolower((string) Str::ulid());
            $label = "Chat {$number}";
            $chats[] = [
                'id' => $id,
                'label' => $label,
                'owner_actor_id' => $actorId,
                'created_at' => $time,
                'updated_at' => $time,
            ];

            foreach ([$actorId, ...$otherActorIds] as $memberId) {
                $joined = $memberId === $actorId ? $time->copy()->subSecond() : $time;
                $members[] = [
                    'id' => strtolower((string) Str::ulid()),
                    'inbox_id' => $id,
                    'actor_id' => $memberId,
                    'created_at' => $joined,
                ];
            }

            foreach ($projectId as $project) {
                $projects[] = [
                    'id' => strtolower((string) Str::ulid()),
                    'inbox_id' => $id,
                    'project_id' => $project,
                    'actor_id' => $actorId,
                ];
            }

            $accounts[] = [
                'id' => strtolower((string) Str::ulid()),
                'inbox_id' => $id,
                'account_id' => $this->account->id,
                'access' => ChatAccountAccess::All->value,
                'is_chosen' => false,
            ];
        }

        DB::table('inboxes')->insert($chats);
        DB::table('inbox_members')->insert($members);
        DB::table('chat_projects')->insert($projects);
        DB::table('chat_accounts')->insert($accounts);
    }
}
