<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Copies what was chosen for a chat until now: its GitHub account, the one chat an integration is used in, and the chats
 * where agents do everything with it at once. An account says itself what it is in the other chats of its owner. The
 * places it is copied from stay as they are, so the version before this one still runs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->string('new_chats')->default('needs_approval');
        });

        DB::table('integration_accounts')->where('provider', 'github')->update(['new_chats' => 'all']);

        foreach (DB::table('chat_github_accounts')->orderBy('id')->get() as $chosen) {
            $this->set($chosen->inbox_id, $chosen->account_id, 'all');
        }

        foreach (DB::table('described_services')->orderBy('id')->get() as $service) {
            $isInOneChat = $service->inbox_id !== null;

            if ($isInOneChat) {
                DB::table('integration_accounts')->where('id', $service->account_id)->update(['new_chats' => 'off']);

                $this->set($service->inbox_id, $service->account_id, 'needs_approval');
            }

            foreach (json_decode($service->allowed_chats, true) as $chatId) {
                if (! $isInOneChat || $chatId === $service->inbox_id) {
                    $this->set($chatId, $service->account_id, 'at_once');
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->dropColumn('new_chats');
        });
    }

    /**
     * Sets the account in the chat, unless that chat is gone.
     */
    private function set(string $inboxId, string $accountId, string $access): void
    {
        if (DB::table('inboxes')->where('id', $inboxId)->doesntExist()) {
            return;
        }

        DB::table('chat_accounts')->upsert(
            [
                'id' => Str::lower((string) Str::ulid()),
                'inbox_id' => $inboxId,
                'account_id' => $accountId,
                'access' => $access,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            ['inbox_id', 'account_id'],
            ['access', 'updated_at'],
        );
    }
};
