<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Keeps every version of an integration; what each offers now is the first one kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_versions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('integration_accounts')->cascadeOnDelete();
            $table->unsignedInteger('number');

            $table->string('approver_actor_id', 64);
            $table->string('proposer_actor_id', 64)->nullable();

            $table->unsignedInteger('restored_number')->nullable();
            $table->string('name', 80);
            $table->jsonb('definition');
            $table->timestampTz('created_at');

            $table->unique(['account_id', 'number']);
        });

        $accounts = DB::table('integration_accounts')->whereNotNull('definition')->get();

        $versions = $accounts->map(static fn (object $account): array => [
            'id' => (string) Str::ulid(),
            'account_id' => $account->id,
            'number' => $account->version,
            'approver_actor_id' => $account->owner_actor_id,
            'name' => $account->name ?? $account->provider,
            'definition' => $account->definition,
            'created_at' => $account->updated_at,
        ]);

        DB::table('integration_versions')->insert($versions->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_versions');
    }
};
