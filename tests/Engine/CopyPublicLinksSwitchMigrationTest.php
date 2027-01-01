<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Settings\Contracts\Settings;
use App\Engine\Sharing\PublicLinks;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('app/Engine/Settings/migrations/2028_01_09_120000_copy_the_public_links_switch.php')]
final class CopyPublicLinksSwitchMigrationTest extends EngineTestCase
{
    public function test_the_choice_made_for_artifacts_holds_for_everything_shared(): void
    {
        $this->storeTheSwitchOfArtifacts();

        (require base_path('app/Engine/Settings/migrations/2028_01_09_120000_copy_the_public_links_switch.php'))->up();

        $this->assertTrue($this->app->make(Settings::class)->switchOf(PublicLinks::ON_SETTING));
    }

    /**
     * The switch turned on, as artifacts stored it.
     */
    #[WritesRecords('the switch as artifacts stored it, which no command makes any more')]
    private function storeTheSwitchOfArtifacts(): void
    {
        DB::table('setting_values')->insert([
            'id' => strtolower((string) Str::ulid()),
            'key' => 'artifacts.public_links',
            'value' => 'true',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
