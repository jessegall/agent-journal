<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Migrations;

use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Profiles/database/migrations/2027_02_17_100000_give_profiles_a_choice_for_each_driver.php')]
final class ChoiceForEachDriverMigrationTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_a_profile_keeps_what_it_ran_on_as_the_choice_of_its_driver(): void
    {
        $this->actor();
        $id = $this->profile()->id;

        $this->asBefore($id, 'codex', 'gpt-6-luna', 'ultra');

        $path = 'domain/Profiles/database/migrations/2027_02_17_100000_give_profiles_a_choice_for_each_driver.php';

        (require base_path($path))->up();

        $profile = Profile::query()->findOrFail($id);

        $this->assertSame(['codex', 'gpt-6-luna', 'ultra'], [$profile->driver->key(), $profile->model, $profile->effort]);
        $this->assertSame(['claude', 'haiku', 'max'], array_values($profile->choices[0]->toArray()));
    }

    /**
     * Puts the table and the profile back as an earlier version had them.
     */
    #[WritesRecords('a profile with one driver, model and effort, as an earlier version made it')]
    private function asBefore(string $id, string $driver, string $model, string $effort): void
    {
        Schema::table('profiles', static function (Blueprint $table): void {
            $table->dropColumn('choices');
            $table->string('model')->default('');
            $table->string('effort')->default('');
        });

        DB::table('profiles')->where('id', $id)->update(compact('driver', 'model', 'effort'));
    }
}
