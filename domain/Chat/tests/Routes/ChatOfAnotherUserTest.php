<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Http\Actions\ReaderActionAddress;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\EngineTestCase;

#[CoversClass(ChatRequest::class)]
final class ChatOfAnotherUserTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_no_address_of_a_chat_opens_it_for_a_user_who_is_not_in_it(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Private', members: [$this->actor(), $this->agentActor()]);
        $message = $inboxes->send($chat->id, 'Only for me');

        $this->withExceptionHandling()->actingAs($this->newActor());

        $open = [];

        foreach (Facades\Route::getRoutes()->getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'chats/{inbox}')) {
                continue;
            }

            $path = str_replace(['{inbox}', '{message}'], [$chat->id, $message->id], $route->uri());
            $path = preg_replace('/\{\w+\??\}/', $message->id, $path);
            $response = $this->followingRedirects()->call(self::methodOf($route), $path);

            if ($response->status() !== 404) {
                $open[] = "{$response->status()} {$route->uri()}";
            }
        }

        $this->assertSame([], $open);
    }

    public function test_someone_invited_to_read_along_reads_and_changes_nothing_until_they_may_take_part(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Private', members: [$this->actor()]);
        $message = $inboxes->send($chat->id, 'Hello');
        $guest = $this->newActor();

        $this->dispatch(new AddInboxMemberCommand($chat->id, $guest->actorId(), InboxAccess::Read));

        $this->withExceptionHandling()->actingAs($guest);

        $this->get("/chats/{$chat->id}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('conversation.mayWrite', false)
            ->has('conversation.messageControls', 1));

        $this->post("/chats/{$chat->id}/pin")->assertRedirect();

        foreach (['messages', 'agent', 'rename', 'archive', 'delete', "messages/{$message->id}/reactions"] as $change) {
            $this->post("/chats/{$chat->id}/{$change}", ['body' => 'Hi', 'reaction' => '👍'])->assertForbidden();
        }

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $guest->actorId(), InboxAccess::Full));

        $this->post("/chats/{$chat->id}/messages", ['body' => 'Hi'])->assertRedirect();
    }

    public function test_nobody_lets_themselves_in_or_changes_a_chat_by_a_button_address(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Private', members: [$this->actor()]);
        $guest = $this->newActor();

        $this->post(
            ReaderActionAddress::of(RenameInboxCommand::class, $chat->id, ['label' => 'Ours']),
        )->assertRedirect();

        $this->withExceptionHandling()->actingAs($guest);
        $this->current()->actAs($guest);

        $entering = ReaderActionAddress::of(AddInboxMemberCommand::class, $chat->id, ['member' => $guest->actorId()]);
        $renaming = ReaderActionAddress::of(RenameInboxCommand::class, $chat->id, ['label' => 'Mine']);

        $this->post($entering)->assertNotFound();
        $this->post($renaming)->assertNotFound();
        $inbox = $inboxes->findMany(InboxFilters::all()->withMembers()->only($chat->id))[$chat->id];

        $this->assertNotContains($guest->actorId(), $inbox->memberActorIds());

        $this->dispatch(new AddInboxMemberCommand($chat->id, $guest->actorId(), InboxAccess::Read));

        $takingPart = ['member' => $guest->actorId(), 'access' => 'full'];

        $this->post(ReaderActionAddress::of(ChangeInboxAccessCommand::class, $chat->id, $takingPart))->assertNotFound();
        $this->post($renaming)->assertNotFound();
        $this->assertEmpty($inboxes->findMany(InboxFilters::writableBy($guest)->only($chat->id)));
    }

    public function test_a_member_with_full_access_cannot_rename_set_or_delete_the_chat_of_another(): void
    {
        $owner = $this->actor();
        $member = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Shared', members: [$owner, $member]);

        $this->withExceptionHandling()->actingAs($member);
        $this->current()->actAs($member);

        $this->post(route('chats.rename', $chat->id), ['label' => 'Ours'])->assertForbidden();
        $this->post(route('chats.settings.update', $chat->id), ['notifiesWhenBehind' => false])->assertForbidden();
        $this->post(route('chats.delete', $chat->id))->assertForbidden();
        $this->post(ReaderActionAddress::of(DeleteInboxCommand::class, $chat->id))->assertNotFound();

        $this->assertSame('Shared', $inboxes->findMany(InboxFilters::all()->only($chat->id))[$chat->id]->label);

        $this->actingAs($owner);
        $this->current()->actAs($owner);

        $this->post(route('chats.rename', $chat->id), ['label' => 'Mine'])->assertRedirect();
        $this->post(route('chats.delete', $chat->id))->assertRedirect();
        $this->assertEmpty($inboxes->findMany(InboxFilters::all()->only($chat->id)));
    }

    public function test_only_the_owner_changes_the_chat_and_its_agent_while_others_still_take_part(): void
    {
        $owner = $this->actor();
        $member = $this->newActor();
        $agentActor = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Shared', members: [$owner, $member, $agentActor]);
        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agentActor->actorId()))->sole();
        Agent::query()->whereKey($agent->id)->update(['owner_actor_id' => $owner->actorId()]);
        $renaming = ReaderActionAddress::of(RenameInboxCommand::class, $chat->id, ['label' => 'Ours']);
        $changing = ReaderActionAddress::of(UpdateAgentCommand::class, $agent->id, ['compactWindow' => 500_000]);

        $this->withExceptionHandling()->actingAs($member);
        $this->current()->actAs($member);

        $this->post($renaming)->assertNotFound();
        $this->post($changing)->assertNotFound();
        $this->post("/chats/{$chat->id}/messages", ['body' => 'Hi'])->assertRedirect();

        $this->actingAs($owner);
        $this->current()->actAs($owner);

        $this->post($renaming)->assertRedirect();
        $this->post($changing)->assertRedirect();
        $this->assertDatabaseHas('inboxes', ['id' => $chat->id, 'label' => 'Ours']);
    }

    public function test_the_agent_of_a_chat_is_changed_only_by_who_takes_part_in_it(): void
    {
        $user = $this->actor();
        $agentActor = $this->agentActor();

        $this->domain(InboxesApi::class)->create(label: 'Private', members: [$user, $agentActor]);

        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agentActor->actorId()))->sole();
        $change = ReaderActionAddress::of(UpdateAgentCommand::class, $agent->id, ['compactWindow' => 500_000]);

        $this->post($change)->assertRedirect();

        $this->withExceptionHandling()->actingAs($this->newActor())->post($change)->assertNotFound();
    }

    public function test_a_file_of_a_chat_is_not_found_for_a_user_who_is_not_in_it(): void
    {
        Storage::fake('uploads');

        $chat = $this->domain(InboxesApi::class)->create(label: 'Private', members: [$this->actor()]);

        $this->post("/chats/{$chat->id}/messages", [
            'body' => 'Look',
            'files' => [UploadedFile::fake()->createWithContent('plan.txt', 'Only for me')],
        ]);

        $uploadId = DB::table('uploads')->value('id');

        $this->get("/files/{$uploadId}/content")->assertOk();
        $this->withExceptionHandling()->actingAs($this->newActor());
        $this->get("/files/{$uploadId}/content")->assertNotFound();
    }

    public function test_the_search_finds_a_chat_and_its_messages_for_its_members_alone(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Private', members: [$this->actor()]);

        $inboxes->send($chat->id, 'Only the zeppelin knows');

        $this->assertCount(1, $this->found('zeppelin'));

        $this->actingAs($this->newActor());

        $this->assertSame([], $this->found('zeppelin'));
        $this->assertSame([], $this->found('Private'));
    }

    /**
     * What the search box finds for the signed-in user.
     *
     * @param  string  $words
     * @return list<array<string, mixed>>
     */
    private function found(string $words): array
    {
        $found = [];

        $this->get(
            '/files?search='.$words,
        )->assertInertia(static function (AssertableInertia $page) use (&$found): void {
            $page->reloadOnly('searchResults', static function (AssertableInertia $results) use (&$found): void {
                $found = $results->toArray()['props']['searchResults'];
            });
        });

        return $found;
    }

    /**
     * @param  Route  $route
     * @return string
     */
    private static function methodOf(Route $route): string
    {
        return $route->methods()[0];
    }
}
