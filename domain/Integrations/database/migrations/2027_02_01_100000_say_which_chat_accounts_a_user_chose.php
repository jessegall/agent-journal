<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Lets a chat work with several accounts of GitHub. Until now a chat with a chosen one used no other, so each other one of
 * the same user is turned off there. A line the journal wrote itself is told apart from one a user chose.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_accounts', static function (Blueprint $table): void {
            $table->boolean('is_chosen')->default(true);
        });

        $accounts = DB::table('integration_accounts')->where('provider', 'github')->get(['id', 'owner_actor_id']);
        $chosen = DB::table('chat_accounts')
            ->whereIn('account_id', $accounts->pluck('id'))
            ->where('access', '!=', 'off')
            ->orderBy('id')
            ->get();

        foreach ($chosen as $line) {
            $this->turnOffOthers($line->inbox_id, $line->account_id, $accounts);
        }
    }

    public function down(): void
    {
        Schema::table('chat_accounts', static function (Blueprint $table): void {
            $table->dropColumn('is_chosen');
        });
    }

    /**
     * Turns the other accounts of the same user off in the chat, unless something is set for them there.
     *
     * @param  string  $inboxId
     * @param  string  $accountId
     * @param  Collection<int, stdClass>  $accounts
     */
    private function turnOffOthers(string $inboxId, string $accountId, Collection $accounts): void
    {
        $ownerId = $accounts->firstWhere('id', $accountId)->owner_actor_id;

        foreach ($accounts->where('owner_actor_id', $ownerId)->where('id', '!=', $accountId) as $other) {
            DB::table('chat_accounts')->insertOrIgnore([
                'id' => Str::lower((string) Str::ulid()),
                'inbox_id' => $inboxId,
                'account_id' => $other->id,
                'access' => 'off',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
