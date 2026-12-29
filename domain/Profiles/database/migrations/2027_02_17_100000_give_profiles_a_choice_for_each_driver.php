<?php

declare(strict_types=1);

use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Profiles\Support\DriverChoices;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives each profile a model and effort for every driver, keeping what it runs on as the choice of its own driver.
 * A shipped profile whose model a user changed keeps its choices over an update.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', static function (Blueprint $table): void {
            $table->jsonb('choices')->default('[]');
        });

        $choices = app(DriverChoices::class);
        $providers = app(AccountProviderRegistry::class);

        foreach (DB::table('profiles')->select('id', 'driver', 'model', 'effort')->lazyById() as $profile) {
            $own = ['driver' => $profile->driver, 'model' => $profile->model, 'effort' => $profile->effort];
            $completed = $choices->completed([$own], $providers->of($profile->driver));

            DB::table('profiles')->where('id', $profile->id)->update([
                'choices' => json_encode(array_map(static fn ($choice): array => $choice->toArray(), $completed)),
            ]);
        }

        Schema::table('profiles', static function (Blueprint $table): void {
            $table->dropColumn(['model', 'effort']);
        });

        $this->keepChangedModelAsChanged();
    }

    /**
     * Notes the choices of a shipped profile as the user's own where the user changed its model, so an update keeps them.
     */
    private function keepChangedModelAsChanged(): void
    {
        DB::update(
            "update profiles set shipped_digests = shipped_digests || jsonb_build_object('choices', ?::text),"
            ." changed_parts = (changed_parts - 'choice') || jsonb_build_array('choices')"
            ." where changed_parts @> jsonb_build_array('choice')",
            [hash('sha256', WrittenText::EMPTY_TEXT)],
        );
    }
};
