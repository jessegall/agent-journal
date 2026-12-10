<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Web;

use App\Deprecated\Http\Middleware\Web\HandleInertiaRequest;
use App\Deprecated\Http\Pages\AppContext\AppContextData;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A full recovery visit of a signed-in viewer gets its recovery id back beside the viewer, so the shell knows the
 * answer is the one it asked for; a malformed id or an ordinary visit gets none.
 */
#[TestsMachinery(HandleInertiaRequest::class)]
final class HandleInertiaRequestTest extends TestCase
{
    use RefreshHookDatabase;

    private const string RECOVERY_ID = '0f7c2f8e-5b1a-4c3d-9e2f-6a7b8c9d0e1f';

    public function test_a_signed_in_recovery_visit_gets_its_recovery_id_back_beside_the_viewer(): void
    {
        $this->journal->owner()->installProfiles()->setupsSetAside();

        $response = $this->actingAs($this->journal->ownerUser())
            ->get(route('home'), [AppContextData::RECOVERY_HEADER => self::RECOVERY_ID]);

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('recoveryId', self::RECOVERY_ID)
            ->where('viewer.id', $this->journal->ownerUser()->id)
            ->etc());
    }

    public function test_an_ordinary_visit_or_a_malformed_id_gets_no_recovery_id(): void
    {
        $this->journal->owner()->installProfiles()->setupsSetAside();
        $owner = $this->actingAs($this->journal->ownerUser());

        $owner->get(route('home'))
            ->assertInertia(fn (AssertableInertia $page) => $page->missing('recoveryId')->etc());
        $owner->get(route('home'), [AppContextData::RECOVERY_HEADER => 'not an id'])
            ->assertInertia(fn (AssertableInertia $page) => $page->missing('recoveryId')->etc());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
