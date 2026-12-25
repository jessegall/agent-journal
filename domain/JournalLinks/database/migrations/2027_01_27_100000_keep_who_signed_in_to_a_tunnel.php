<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A tunnel keeps whose sign-in it is opened with, and since when. One that has all it is opened with is signed in from
 * now on, so it opens as before; its key may be in use elsewhere, as it was made there.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_tunnels', function (Blueprint $table): void {
            $table->string('provider', 64)->change();

            $table->foreignUlid('signer_actor_id')->nullable()->constrained('actors');
            $table->string('username', 200)->nullable();
            $table->string('own_address')->nullable();
            $table->boolean('is_key_shared')->default(true);
            $table->timestampTz('signed_in_at')->nullable();
        });

        DB::table('journal_tunnels')
            ->whereNotNull('key_reference')
            ->where(static fn ($complete) => $complete->whereNotNull('server')->orWhere('provider', 'ngrok'))
            ->update(['signed_in_at' => DB::raw('created_at')]);

        DB::table('journal_tunnels')->where('provider', 'tunler')->update(['is_address_kept' => true]);
    }

    public function down(): void
    {
        Schema::table('journal_tunnels', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('signer_actor_id');
            $table->dropColumn(['username', 'own_address', 'is_key_shared', 'signed_in_at']);
        });
    }
};
