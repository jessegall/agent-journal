<?php

declare(strict_types=1);

use Domain\Integrations\IntegrationRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Approves the reads of each account its owner connected from the command line, which left them waiting.
     */
    public function up(): void
    {
        $accounts = DB::table('integration_accounts')->where('status', 'connected')->whereNull('reads_hash');

        foreach ($accounts->clone()->distinct()->pluck('provider') as $provider) {
            foreach (app(IntegrationRegistry::class)->find($provider) as $service) {
                $accounts->clone()->where('provider', $provider)->update(['reads_hash' => $service->readsHash()]);
            }
        }
    }
};
