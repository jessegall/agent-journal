<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A request refused as signed out leaves the same notice as an account found signed out, so the owner sees one line:
 * an open refused notice beside an open sign-in notice of its driver goes, and every other one becomes a sign-in notice.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            delete from account_notices refused
            where refused.reason = 'sign_in_rejected' and refused.resolved_at is null and exists (
                select 1 from account_notices open_notice
                where open_notice.driver = refused.driver
                    and open_notice.reason = 'needs_sign_in'
                    and open_notice.resolved_at is null
            )
            SQL);

        DB::statement("update account_notices set reason = 'needs_sign_in' where reason = 'sign_in_rejected'");
    }
};
