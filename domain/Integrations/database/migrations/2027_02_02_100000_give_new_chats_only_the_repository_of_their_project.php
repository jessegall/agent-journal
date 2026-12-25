<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * From now on a new chat reaches the repository of its project alone. The chats there are keep every repository, as do
 * the integrations of a chat that is shared with another journal and whose agents may work there.
 */
return new class extends Migration
{
    public function up(): void
    {
        $github = DB::table('integration_accounts')->where('provider', 'github')->where('new_chats', 'all');

        foreach ($github->clone()->get(['id', 'owner_actor_id']) as $account) {
            $chatIds = DB::table('inbox_members')->where('actor_id', $account->owner_actor_id)->pluck('inbox_id');

            $this->keep($account->id, $chatIds->all(), 'all', isChosen: false);
        }

        $github->update(['new_chats' => 'chosen']);

        if (Schema::hasTable('journal_links')) {
            $this->keepSharedChats();
        }
    }

    public function down(): void
    {
        DB::table('integration_accounts')->where('provider', 'github')->where('new_chats', 'chosen')->update([
            'new_chats' => 'all',
        ]);
    }

    /**
     * Keeps every integration of the owner of a shared chat on there, where the agents may work.
     */
    private function keepSharedChats(): void
    {
        $chatIds = DB::table('journal_links')->where('is_work_allowed', true)->whereNotNull('inbox_id')->pluck('inbox_id');

        foreach (DB::table('inboxes')->whereIn('id', $chatIds)->get(['id', 'owner_actor_id']) as $chat) {
            $accounts = DB::table('integration_accounts')
                ->where('owner_actor_id', $chat->owner_actor_id)
                ->where('provider', '!=', 'github')
                ->where('new_chats', '!=', 'off')
                ->get(['id', 'new_chats']);

            foreach ($accounts as $account) {
                $this->keep($account->id, [$chat->id], $account->new_chats, isChosen: true);
            }
        }
    }

    /**
     * Writes what the account is in the chats where nothing is set for it.
     *
     * @param  string  $accountId
     * @param  array<int, string>  $chatIds
     * @param  string  $access
     * @param  bool  $isChosen
     */
    private function keep(string $accountId, array $chatIds, string $access, bool $isChosen): void
    {
        $lines = array_map(static fn (string $chatId): array => [
            'id' => Str::lower((string) Str::ulid()),
            'inbox_id' => $chatId,
            'account_id' => $accountId,
            'access' => $access,
            'is_chosen' => $isChosen,
            'created_at' => now(),
            'updated_at' => now(),
        ], $chatIds);

        foreach (array_chunk($lines, 500) as $some) {
            DB::table('chat_accounts')->insertOrIgnore($some);
        }
    }
};
