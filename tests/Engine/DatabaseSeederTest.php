<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;
use Illuminate\Support\Facades\Hash;

#[EngineTest(DatabaseSeeder::class)]
final class DatabaseSeederTest extends EngineTestCase
{
    private const string EMAIL = 'owner@journal.local';

    private const string PASSWORD = 'password';

    public function test_an_empty_database_gets_the_first_user_with_the_login_the_form_fills_in_and_the_shipped_profiles(): void
    {
        config([
            'journal.web.local_sign_in.email' => self::EMAIL,
            'journal.web.local_sign_in.password' => self::PASSWORD,
        ]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->sole();

        $this->assertSame(self::EMAIL, $user->email);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertNotEmpty($this->domain(ProfilesApi::class)->findMany(ProfileFilters::all()->limit(20)));
    }

    public function test_an_install_without_a_development_login_seeds_nobody(): void
    {
        config(['journal.web.local_sign_in.email' => '']);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }
}
