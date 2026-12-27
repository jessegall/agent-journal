<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Models;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsServices;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatAccount::class)]
final class ChatAccountTest extends EngineTestCase
{
    use SeedsIntegrations;
    use SeedsServices;

    private const string LIMITED = '2027_02_02_100000_give_new_chats_only_the_repository_of_their_project.php';

    private const string COPY = '2027_01_31_100200_copy_what_was_chosen_for_a_chat.php';

    #[WritesRecords('what was chosen for a chat in the places of an older version')]
    public function test_the_update_copies_what_was_chosen_for_each_chat(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $user = $this->actor();
        [$first, $second] = [$this->chatOf($user), $this->chatOf($user)];

        $this->setUpSeedsIntegrations();

        $github = $this->connectedAccount($user)->id;

        $this->setUpSeedsServices();

        $everywhere = $this->weatherAccount($user)->id;
        $inOne = $this->weatherAccount($user)->id;

        $migration = $this->migration(self::COPY);
        $migration->down();

        DB::table('chat_accounts')->delete();
        DB::table('chat_github_accounts')->insert([
            'id' => Str::lower((string) Str::ulid()),
            'inbox_id' => $first,
            'account_id' => $github,
        ]);
        DB::table('described_services')->where('account_id', $everywhere)->update([
            'allowed_chats' => json_encode([$second, 'a chat that is gone'], JSON_THROW_ON_ERROR),
        ]);
        DB::table('described_services')->where('account_id', $inOne)->update(['inbox_id' => $first]);

        $migration->up();

        $this->assertEqualsCanonicalizing([
            [$first, $github, 'all'],
            [$second, $everywhere, 'at_once'],
            [$first, $inOne, 'needs_approval'],
        ], ChatAccount::query()->get()->map(static fn (ChatAccount $set): array => [
            $set->inbox_id,
            $set->account_id,
            $set->access->value,
        ])->all());

        $this->assertSame(['all', 'needs_approval', 'off'], array_map(
            static fn (string $id): string => IntegrationAccount::query()->findOrFail($id)->new_chats->value,
            [$github, $everywhere, $inOne],
        ));

        $this->assertDatabaseCount('chat_github_accounts', 1);
    }

    #[WritesRecords('accounts and a shared chat of an older version')]
    public function test_the_update_keeps_every_chat_as_it_is_and_gives_new_ones_their_project_alone(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $user = $this->actor();
        [$old, $chosen, $shared] = [$this->chatOf($user), $this->chatOf($user), $this->chatOf($user)];

        $this->setUpSeedsIntegrations();

        $github = IntegrationAccount::query()->findOrFail($this->connectedAccount($user)->id);

        $this->setUpSeedsServices();

        $weather = $this->weatherAccount($user);

        DB::table('integration_accounts')->where('id', $github->id)->update(['new_chats' => 'all']);
        DB::table('journal_links')->insert([
            'id' => Str::lower((string) Str::ulid()),
            'inbox_id' => $shared,
            'actor_id' => $user->actorId(),
            'role' => 'host',
            'state' => 'active',
            'journal_name' => 'Supplier',
            'known_types' => '[]',
            'is_work_allowed' => true,
        ]);

        $this->seedAsCommand(static fn () => ChatAccount::create($github, $chosen, ChatAccountAccess::Off));

        $this->migration(self::LIMITED)->up();

        $accesses = fn (IntegrationAccount $account): array => array_map(
            fn (string $id): string => $this->app->make(ChatAccountReader::class)->accessIn($id, $account->refresh())->value,
            [$old, $chosen, $this->chatOf($user)],
        );

        $this->assertSame(['all', 'off', 'chosen'], $accesses($github));

        $kept = ChatAccount::query()->forAccount($weather->id)->sole();

        $this->assertSame([$shared, 'needs_approval', true], [$kept->inbox_id, $kept->access->value, $kept->is_chosen]);
    }

    /**
     * The id of a chat of the user alone.
     */
    private function chatOf(Actor $user): string
    {
        return $this->domain(InboxesApi::class)->createFor($user, 'Talk', [$user])->id;
    }

    /**
     * The migration in the file.
     */
    private function migration(string $file): Migration
    {
        return require base_path("domain/Integrations/database/migrations/{$file}");
    }
}
