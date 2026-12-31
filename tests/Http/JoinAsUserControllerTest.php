<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\Users\JoinAsUserController;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\Users\UserAddedDialog;
use App\Http\Requests\AddUserRequest;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinAsUserController::class)]
final class JoinAsUserControllerTest extends EngineTestCase
{
    use ConfirmsPasswords;

    private User $owner;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withExceptionHandling();

        $this->owner = $this->makeOwner(User::ofActor($this->actor()));
        $this->owner->joined_at = now()->toImmutable();
        $this->owner->save();

        $this->actingAs($this->owner);
    }

    public function test_an_added_user_gets_a_link_chooses_a_password_and_is_signed_in(): void
    {
        $this->add([
            'firstName' => 'Grace',
            'lastName' => 'Hopper',
            'email' => 'Grace@Example.com',
        ])->assertSessionHasNoErrors();

        $grace = User::ofEmail('grace@example.com');
        $link = $this->linkOf($grace);

        $this->signOut();

        $this->get($link)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Password')
            ->where('createHref', $this->joins(?)));

        $this->assertAuthenticatedAs($grace->refresh());
        $this->assertTrue($grace->hasJoined());

        $this->signOut();

        $this->get($link)->assertRedirect(route('login'));
    }

    /**
     * Sends the form of the first step.
     *
     * @param  array<string, string>  $user
     * @return TestResponse<Response>
     */
    private function add(array $user): TestResponse
    {
        $this->openBrowser();

        $question = $this->from(route('users.index'))->post(route('users.store'), [
            ...$user,
            AddUserRequest::NEXT_DIALOG => DialogReferenceData::to(UserAddedDialog::class)->key,
        ]);

        return $this->confirmPassword($question);
    }

    /**
     * @param  string  $address
     * @return bool
     */
    private function joins(string $address): bool
    {
        $this->post($address, ['password' => 'My-own-words-1'])->assertRedirect('/');

        return true;
    }

    /**
     * The link the Users page gives for the user.
     */
    private function linkOf(User $user): string
    {
        $page = $this->get(route('users.index'))->assertOk()->viewData('page');
        $links = array_column($page['props']['users']['users'], 'joinHref', 'id');

        return (string) $links[$user->id];
    }
}
