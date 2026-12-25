<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Models;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsServices;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\Tests;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[Tests(ChatAccount::class)]
final class ChatAccountTest extends EngineTestCase
{
    use SeedsIntegrations;
    use SeedsServices;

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

        $migration = $this->copy();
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

    /**
     * The id of a chat of the user alone.
     */
    private function chatOf(Actor $user): string
    {
        return $this->domain(InboxesApi::class)->createFor($user, 'Talk', [$user])->id;
    }

    /**
     * The migration that copies the choices.
     */
    private function copy(): Migration
    {
        return require base_path('domain/Integrations/database/migrations/'.self::COPY);
    }
}
