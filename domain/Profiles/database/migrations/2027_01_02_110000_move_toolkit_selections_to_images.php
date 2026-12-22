<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * A profile picks an image in place of composing its own toolkits: each profile's applied toolkits become an image
 * named after the profile, built as it was, which the profile picks; the selections and their saves go.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', static function (Blueprint $table): void {
            $table->ulid('toolkit_image_id')->nullable();
            $table->foreign('toolkit_image_id')->references('id')->on('toolkit_images')->nullOnDelete();
        });

        foreach ($this->appliedSelections() as $selection) {
            $this->moveToImage($selection);
        }

        Schema::drop('toolkit_choices');
        Schema::drop('toolkit_selections');
    }

    /**
     * Every selection that applied a choice, with its profile's name, the applied choice's manifest and when it was
     * saved.
     *
     * @return list<stdClass>
     */
    private function appliedSelections(): array
    {
        return DB::table('toolkit_selections')
            ->join('profiles', 'profiles.id', '=', 'toolkit_selections.profile_id')
            ->join('toolkit_choices', static function (JoinClause $join): void {
                $join->on('toolkit_choices.toolkit_selection_id', '=', 'toolkit_selections.id')
                    ->on('toolkit_choices.number', '=', 'toolkit_selections.applied_version');
            })
            ->whereNotNull('toolkit_selections.applied_digest')
            ->select([
                'toolkit_selections.profile_id',
                'toolkit_selections.applied_digest',
                'toolkit_selections.applied_keys',
                'toolkit_selections.arrangement',
                'profiles.name',
                'toolkit_choices.manifest',
                'toolkit_choices.created_at',
            ])
            ->get()
            ->all();
    }

    /**
     * Makes the image of the selection's applied toolkits, ready on the build it had, and has its profile pick it.
     */
    private function moveToImage(stdClass $selection): void
    {
        $manifest = json_decode($selection->manifest, true);
        $chosen = $this->arranged($manifest['chosen'], json_decode($selection->arrangement, true));
        $pins = array_map(static fn (array $toolkit): string => "{$toolkit['key']}@{$toolkit['version']}", $chosen);
        $id = (string) Str::ulid();

        DB::table('toolkit_images')->insert([
            'id' => $id,
            'name' => $selection->name,
            'toolkits' => json_encode(array_column($chosen, 'key')),
            'status' => 'ready',
            'version' => 1,
            'build_pins' => json_encode($pins),
            'build_digest' => $selection->applied_digest,
            'live_pins' => json_encode($pins),
            'live_keys' => $selection->applied_keys,
            'live_digest' => $selection->applied_digest,
            'built_at' => $selection->created_at,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('profiles')->where('id', $selection->profile_id)->update(['toolkit_image_id' => $id]);
    }

    /**
     * The chosen toolkits in the order their owner gave them; one without a place stands first.
     *
     * @param  list<array{key: string, version: int}>  $chosen
     * @param  list<string>  $arrangement
     * @return list<array{key: string, version: int}>
     */
    private function arranged(array $chosen, array $arrangement): array
    {
        usort($chosen, fn (array $first, array $second): int => $this->positionOf($first, $arrangement)
            <=> $this->positionOf($second, $arrangement));

        return $chosen;
    }

    /**
     * The place its owner gave the toolkit; before all others for one without a place.
     *
     * @param  array{key: string, version: int}  $toolkit
     * @param  list<string>  $arrangement
     * @return int
     */
    private function positionOf(array $toolkit, array $arrangement): int
    {
        $position = array_search($toolkit['key'], $arrangement, true);

        return $position === false ? -1 : (int) $position;
    }
};
