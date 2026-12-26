<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\Models\Support\HookDatabaseUser;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(HookDatabaseUser::class)]
final class HookDatabaseUserTest extends EngineTestCase
{
    #[TestWith(['users', 'select', false])]
    #[TestWith(['hook_events', 'insert', true])]
    #[TestWith(['hook_events', 'delete', false])]
    #[TestWith(['driver_runs', 'update', false])]
    #[TestWith(['hook_receipts', 'insert', true])]
    #[TestWith(['hook_settings', 'select', true])]
    #[TestWith(['setting_values', 'select', false])]
    public function test_the_user_may_do_only_what_the_answers_need(string $table, string $right, bool $isAllowed): void
    {
        DB::statement("grant select on users to \"{$this->renewedUser()}\"");

        $user = $this->renewedUser();

        $this->assertSame($isAllowed, DB::scalar('select has_table_privilege(?, ?, ?)', [$user, $table, $right]));
    }

    #[TestWith(['tool_cards', 'card', true])]
    #[TestWith(['driver_runs', 'subject', false])]
    #[TestWith(['hook_events', 'payload', false])]
    #[TestWith(['driver_runs', 'token_hash', true])]
    public function test_the_user_reads_only_the_columns_the_answers_need(string $table, string $column, bool $isRead): void
    {
        $user = $this->renewedUser();

        $found = DB::scalar('select has_column_privilege(?, ?, ?, ?)', [$user, $table, $column, 'select']);

        $this->assertSame($isRead, $found);
    }

    public function test_the_user_is_no_owner_of_anything_and_makes_nothing(): void
    {
        $rights = DB::selectOne(
            'select rolsuper, rolcreatedb, rolcreaterole, rolcanlogin from pg_roles where rolname = ?',
            [$this->renewedUser()],
        );

        $this->assertSame([false, false, false, true], array_values((array) $rights));
        $this->assertFalse(DB::scalar("select has_schema_privilege(?, 'public', 'create')", [$this->renewedUser()]));
    }

    /**
     * The name of the user, once its rights were given anew.
     */
    private function renewedUser(): string
    {
        $this->app->make(HookDatabaseUser::class)->renew();

        return DB::connection()->getDatabaseName().'_hooks';
    }
}
