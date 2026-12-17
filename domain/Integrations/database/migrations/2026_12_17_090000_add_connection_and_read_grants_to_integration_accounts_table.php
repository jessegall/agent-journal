<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The connection fingerprint of the GitHub service file every existing account was connected under, frozen here
     * as it stood, so a later file never changes what an old account was granted.
     */
    private const string GITHUB_CONNECTION = '[2,"github","api.github.com",'
        .'{"format":"bearer_get","identity":"/user","subject":"id","login":"login","cli":true},'
        .'"github_project"]';

    public function up(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->char('connection_hash', 64)->nullable();
            $table->char('reads_hash', 64)->nullable();
        });

        $connectionHash = hash('sha256', self::GITHUB_CONNECTION);

        DB::table('integration_accounts')->where('provider', 'github')->update(['connection_hash' => $connectionHash]);
    }
};
