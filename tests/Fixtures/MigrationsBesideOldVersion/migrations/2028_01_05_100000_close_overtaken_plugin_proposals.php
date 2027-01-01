<?php

declare(strict_types=1);

use Domain\Plugins\Dto\PluginVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps which version replaced a proposal, and closes the waiting ones their project has overtaken.
     */
    public function up(): void
    {
        Schema::table('plugin_proposals', static function (Blueprint $table): void {
            $table->string('replaced_by_version', 120)->nullable();
        });

        $waiting = DB::table('plugin_proposals as proposal')
            ->join('plugin_releases as proposed', 'proposed.id', '=', 'proposal.release_id')
            ->join('project_plugins as choice', static function (JoinClause $join): void {
                $join->on('choice.plugin_id', '=', 'proposed.plugin_id')
                    ->on('choice.project_id', '=', 'proposal.project_id');
            })
            ->join('plugin_releases as used', 'used.id', '=', 'choice.release_id')
            ->where('proposal.status', 'waiting')
            ->where('choice.state', 'on')
            ->get(['proposal.id', 'proposed.version as proposed', 'used.version as used']);

        foreach ($waiting as $proposal) {
            if (PluginVersion::compareTexts($proposal->used, $proposal->proposed) >= 0) {
                DB::table('plugin_proposals')->where('id', $proposal->id)->update([
                    'status' => 'replaced',
                    'replaced_by_version' => $proposal->used,
                ]);
            }
        }
    }

    /**
     * Drops which version replaced a proposal.
     */
    public function down(): void
    {
        Schema::table('plugin_proposals', static function (Blueprint $table): void {
            $table->dropColumn('replaced_by_version');
        });
    }
};
