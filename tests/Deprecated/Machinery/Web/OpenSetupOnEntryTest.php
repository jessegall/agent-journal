<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Web;

use App\Deprecated\Http\Middleware\Web\OpenSetupOnEntry;
use App\Deprecated\Http\Pages\Home\HomePage;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\WelcomeSetup;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsMachinery(OpenSetupOnEntry::class)]
final class OpenSetupOnEntryTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_owner_opening_the_journal_is_taken_to_the_welcome_still_open(): void
    {
        $this->journal->owner();

        $response = $this->actingAs($this->journal->ownerUser())->get(route('home'));

        $run = SetupRun::query()->acrossActors()->where('setup_key', WelcomeSetup::KEY)->sole();
        $response->assertRedirect(route('setups.show', ['run' => $run->id]));
    }

    public function test_an_owner_whose_setups_are_set_aside_sees_home(): void
    {
        $this->journal->owner()->installProfiles()->setupsSetAside();

        $response = $this->actingAs($this->journal->ownerUser())->get(route('home'));

        $response->assertInertia(fn (AssertableInertia $page) => $page->component(HomePage::COMPONENT)->etc());
    }

    public function test_a_member_opening_the_journal_is_offered_no_setup(): void
    {
        $this->journal->owner()->user('Member');

        $response = $this->actingAs($this->journal->userCalled('Member'))->get(route('home'));

        $this->assertFalse($response->isRedirect(route('setups.show', ['run' => 'any'])));
        $this->assertFalse(SetupRun::query()->acrossActors()->exists());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
