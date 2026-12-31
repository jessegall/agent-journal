<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\Listeners\RenewHookDatabaseUser;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewHookDatabaseUser::class)]
final class RenewHookDatabaseUserTest extends EngineTestCase
{
    public function test_the_rights_of_the_user_are_given_anew_after_every_update_of_the_tables(): void
    {
        $user = DB::connection()->getDatabaseName().'_hooks';

        event(new MigrationsEnded('up'));

        DB::statement("revoke all on hook_receipts from \"{$user}\"");

        event(new MigrationsEnded('up'));

        $this->assertTrue(DB::scalar("select has_table_privilege(?, 'hook_receipts', 'insert')", [$user]));
    }

    public function test_an_update_without_a_new_table_gives_the_rights_too(): void
    {
        $user = DB::connection()->getDatabaseName().'_hooks';

        event(new MigrationsEnded('up'));

        DB::statement("revoke all on hook_receipts from \"{$user}\"");

        event(new NoPendingMigrations('up'));

        $this->assertTrue(DB::scalar("select has_table_privilege(?, 'hook_receipts', 'insert')", [$user]));
    }

    public function test_an_update_goes_on_where_the_journal_may_make_no_user(): void
    {
        Log::shouldReceive('warning')->once()->withArgs(
            static fn (string $text, array $facts): bool => ! str_contains(json_encode($facts), 'password'),
        );

        DB::statement('set local role pg_monitor');

        $listener = $this->app->make(RenewHookDatabaseUser::class);

        DB::transaction(static fn () => $listener->handle(new MigrationsEnded('up')));

        $this->addToAssertionCount(1);
    }
}
