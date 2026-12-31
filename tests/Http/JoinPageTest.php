<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\Users\UserAddedDialog;
use App\Http\Pages\Setups\Join\JoinPage;
use App\Http\Requests\AddUserRequest;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinPage::class)]
final class JoinPageTest extends EngineTestCase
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

    public function test_the_link_opens_the_step_for_a_password_and_nothing_once_the_user_joined(): void
    {
        $this->add(['firstName' => 'Grace', 'email' => 'grace@example.com']);

        $grace = User::ofEmail('grace@example.com');
        $link = $this->linkOf($grace);

        $this->signOut();

        $this->get($link)->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('setups/Password')
            ->has('createHref'));

        $grace->joined_at = now()->toImmutable();
        $grace->save();

        $this->get($link)->assertRedirect(route('login'));
    }

    public function test_a_link_that_was_changed_opens_nothing(): void
    {
        $this->add(['firstName' => 'Grace', 'email' => 'grace@example.com']);

        $link = $this->linkOf(User::ofEmail('grace@example.com'));

        $this->signOut();

        $this->get($link.'0')->assertForbidden();
        $this->get(route('join', $this->owner->id))->assertForbidden();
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
     * The link the Users page gives for the user.
     */
    private function linkOf(User $user): string
    {
        $page = $this->get(route('users.index'))->assertOk()->viewData('page');
        $links = array_column($page['props']['users']['users'], 'joinHref', 'id');

        return (string) $links[$user->id];
    }
}
