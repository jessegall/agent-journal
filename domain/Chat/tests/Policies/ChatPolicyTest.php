<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Policies;

use App\Engine\Actors\Exceptions\ActorMissing;
use App\Http\Actions\ReaderActionAddress;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatPolicy::class)]
final class ChatPolicyTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_nobody_may_view_or_write_a_missing_chat(): void
    {
        $guest = $this->actor();
        $owner = $this->makeOwner($this->newActor());

        $policy = $this->app->make(ChatPolicy::class);
        $missing = (string) Str::ulid();

        foreach ([$guest, $owner] as $actor) {
            $this->asActor($actor, function () use ($policy, $missing): void {
                $this->assertFalse($policy->view($missing));
                $this->assertTrue($policy->visibleInbox($missing)->isEmpty());
                $this->assertFalse($policy->write($missing));
                $this->assertFalse($policy->view(''));
                $this->assertFalse($policy->write(''));
            });
        }
    }

    public function test_a_chat_nobody_is_in_opens_for_every_user_and_no_other_agent(): void
    {
        $guest = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Empty');
        $policy = $this->app->make(ChatPolicy::class);

        $this->assertTrue($policy->view($inbox->id));
        $this->assertSame($inbox->id, $policy->visibleInbox($inbox->id)->get()->id);
        $this->assertTrue($policy->write($inbox->id));
        $this->assertTrue($policy->isVisibleTo($guest, $inbox->id));
        $this->assertFalse($policy->isVisibleTo($agent, $inbox->id));
    }

    public function test_what_agents_say_among_themselves_opens_for_every_user(): void
    {
        $user = $this->actor();
        $talk = $this->openInbox('Between agents', [$this->agentActor()]);
        $policy = $this->app->make(ChatPolicy::class);

        $this->assertTrue($policy->isVisibleTo($user, $talk->id));
        $this->assertTrue($policy->isVisibleTo($this->newActor(), $talk->id));
    }

    public function test_an_empty_inbox_still_requires_an_acting_viewer(): void
    {
        $inbox = $this->openInbox('Empty');
        $policy = $this->app->make(ChatPolicy::class);

        $this->expectException(ActorMissing::class);

        $this->current()->withoutActor(fn (): bool => $policy->view($inbox->id));
    }

    #[TestWith([true], 'its pages')]
    #[TestWith([false], 'its actions')]
    public function test_no_address_of_a_chat_is_not_found_for_a_user_who_is_not_in_it(bool $isPage): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Private', [$this->actor(), $this->agentActor()]);
        $message = $inboxes->send($chat->id, 'Only for me');

        $this->withExceptionHandling()->actingAs($this->newActor());

        $routes = array_filter(
            Facades\Route::getRoutes()->getRoutes(),
            static fn (Route $route): bool => $route->uri() === 'chats/{inbox}'
                || ($isPage === false && $route->uri() === 'chats/{inbox}/messages'),
        );

        $this->assertNotSame([], $routes);

        foreach ($routes as $route) {
            $path = str_replace(['{inbox}', '{message}'], [$chat->id, $message->id], $route->uri());
            $response = $this->followingRedirects()->call(self::methodOf($route), $path, ['body' => 'Hi']);

            $this->assertSame(200, $response->status(), $route->uri());
        }
    }

    public function test_a_user_invited_to_read_along_may_change_and_write_as_every_user(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Private', [$this->actor()]);
        $inboxes->send($chat->id, 'Hello');
        $guest = $this->newActor();

        $this->dispatch(new AddInboxMemberCommand($chat->id, $guest->actorId(), InboxAccess::Read));

        $this->actingAs($guest);
        $this->current()->actAs($guest);

        $this->get("/chats/{$chat->id}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('conversation.mayWrite', true));

        $this->post(ReaderActionAddress::of(RenameInboxCommand::class, $chat->id, ['label' => 'Ours']))
            ->assertSessionHasNoErrors();
        $this->post("/chats/{$chat->id}/messages", ['body' => 'Hi'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('inboxes', ['id' => $chat->id, 'label' => 'Ours']);
    }

    public function test_a_user_lets_themselves_into_the_chat_of_another_by_a_button_address(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Private', [$this->actor()]);
        $guest = $this->newActor();

        $this->actingAs($guest);
        $this->current()->actAs($guest);

        $entering = ReaderActionAddress::of(AddInboxMemberCommand::class, $chat->id, ['member' => $guest->actorId()]);

        $this->post($entering)->assertSessionHasNoErrors();

        $inbox = $inboxes->findMany(InboxFilters::all()->withMembers()->only($chat->id))[$chat->id];

        $this->assertContains($guest->actorId(), $inbox->memberActorIds());
    }

    public function test_a_member_renames_sets_and_deletes_the_chat_of_another(): void
    {
        $owner = $this->actor();
        $member = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Shared', [$owner, $member]);
        $renaming = ReaderActionAddress::of(RenameInboxCommand::class, $chat->id, ['label' => 'Ours']);

        $this->actingAs($member);
        $this->current()->actAs($member);

        $this->post(route('chats.settings.update', $chat->id), ['notifiesWhenBehind' => false])
            ->assertSessionHasNoErrors();
        $this->post($renaming)->assertSessionHasNoErrors();

        $this->assertSame('Ours', $inboxes->findMany(InboxFilters::all()->only($chat->id))[$chat->id]->label);

        $this->post(ReaderActionAddress::of(DeleteInboxCommand::class, $chat->id))->assertSessionHasNoErrors();

        $this->assertEmpty($inboxes->findMany(InboxFilters::all()->only($chat->id)));
    }

    public function test_a_member_changes_the_chat_and_its_agent(): void
    {
        $owner = $this->actor();
        $member = $this->newActor();
        $agentActor = $this->agentActor();
        $chat = $this->openInbox('Shared', [$owner, $member, $agentActor]);
        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agentActor->actorId()))->sole();
        $renaming = ReaderActionAddress::of(RenameInboxCommand::class, $chat->id, ['label' => 'Ours']);
        $changing = ReaderActionAddress::of(UpdateAgentCommand::class, $agent->id, ['compactWindow' => 200_000]);

        $this->actingAs($member);
        $this->current()->actAs($member);

        $this->post($renaming)->assertSessionHasNoErrors();
        $this->post($changing)->assertSessionHasNoErrors();
        $this->post("/chats/{$chat->id}/messages", ['body' => 'Hi'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('inboxes', ['id' => $chat->id, 'label' => 'Ours']);
    }

    public function test_the_agent_of_a_chat_is_changed_by_every_user(): void
    {
        $user = $this->actor();
        $agentActor = $this->agentActor();

        $this->openInbox('Private', [$user, $agentActor]);

        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agentActor->actorId()))->sole();
        $change = ReaderActionAddress::of(UpdateAgentCommand::class, $agent->id, ['compactWindow' => 200_000]);

        $this->actingAs($this->newActor())->post($change)->assertSessionHasNoErrors();
    }

    public function test_a_file_of_a_chat_opens_for_a_user_who_is_not_in_it(): void
    {
        Storage::fake('uploads');

        $chat = $this->openInbox('Private', [$this->actor()]);

        $this->post("/chats/{$chat->id}/messages", [
            'body' => 'Look',
            'files' => [UploadedFile::fake()->createWithContent('plan.txt', 'Only for me')],
        ]);

        $uploadId = DB::table('uploads')->value('id');

        $this->get("/files/{$uploadId}/content")->assertOk();
        $this->actingAs($this->newActor());
        $this->get("/files/{$uploadId}/content")->assertOk();
    }

    public function test_the_search_finds_a_chat_and_its_messages_for_every_user(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Private', [$this->actor()]);

        $inboxes->send($chat->id, 'Only the zeppelin knows');

        $this->assertCount(1, $this->found('zeppelin'));

        $this->actingAs($this->newActor());

        $this->assertCount(1, $this->found('zeppelin'));
        $this->assertNotSame([], $this->found('Private'));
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
