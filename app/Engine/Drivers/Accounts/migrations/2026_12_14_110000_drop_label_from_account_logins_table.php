<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drops the name a login was given before it ran: the account is named once the provider says who signed in.
     */
    public function up(): void
    {
        Schema::table('account_logins', function (Blueprint $table): void {
            $table->dropColumn('label');
        });
    }
};
