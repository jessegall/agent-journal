<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Responses\NotFoundResponder;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(NotFoundResponder::class)]
final class NotFoundResponderTest extends TestDomainTestCase
{
    public function test_an_address_with_no_page_shows_the_not_found_page_with_a_way_home(): void
    {
        $this->actingAs($this->signedInUser())
            ->get('/no-such-page')
            ->assertNotFound()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('errors/NotFound')
                ->where('homeUrl', '/')
                ->has('navigation'));
    }

    public function test_a_record_that_does_not_exist_shows_the_not_found_page_naming_the_record(): void
    {
        Route::middleware(['web', 'auth'])->get('/boxes/{id}', $this->showCollection(...));

        $expected = __('core.engine.records.record_missing.of', ['record' => 'box']);

        $this->withExceptionHandling()
            ->actingAs($this->signedInUser())
            ->get('/boxes/unknown')
            ->assertNotFound()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('errors/NotFound')
                ->where('text', $expected));
    }

    #[TestWith(['/help/guide/nothing'])]
    #[TestWith(['/help/subjects/nothing/nothing'])]
    #[TestWith(['/settings/domains/nothing'])]
    public function test_a_page_that_is_not_there_shows_the_not_found_page_to_a_visitor_only(string $address): void
    {
        $this->withExceptionHandling()->actingAs($this->signedInUser());

        $this->get($address)
            ->assertNotFound()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('errors/NotFound'));

        $plain = $this->get($address, ['Accept' => '*/*'])->assertNotFound();

        $this->assertStringNotContainsString('errors/NotFound', (string) $plain->getContent());
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->withExceptionHandling()->get('/no-such-page')->assertRedirect('/login');
    }

    /**
     * Shows a shelf by its id, failing when it does not exist.
     */
    private function showCollection(string $id): Box
    {
        return Box::query()->findOrFail($id);
    }

    /**
     * A user who signed in.
     */
    private function signedInUser(): User
    {
        $user = new User();

        $user->name = 'Ada';
        $user->email = 'ada@example.com';
        $user->password = 'secret-words';

        $user->save();

        return $user;
    }
}
