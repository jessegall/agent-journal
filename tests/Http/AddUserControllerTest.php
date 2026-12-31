<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\AddUser\AddUserCommand;
use App\Http\Controllers\Users\AddUserController;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\Users\AddUserDialog;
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

#[TestSubject(AddUserController::class)]
final class AddUserControllerTest extends EngineTestCase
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

    public function test_an_email_address_in_use_is_refused_at_its_field(): void
    {
        $this->add(['firstName' => 'Ada', 'email' => $this->owner->email])->assertSessionHasErrors('email');
    }

    public function test_adding_a_user_goes_on_to_the_step_with_the_link(): void
    {
        $steps = $this->assertDialog(route('users.index'), self::firstStep(), static fn (AssertableInertia $page) => $page
            ->where('dialog.addHref', route('users.store')));

        $this->add(['firstName' => 'Grace', 'email' => 'grace@example.com'])
            ->assertInertiaFlash('dialog.key', $steps['linkStep']['dialog']['key']);

        $this->assertTrue(User::query()->withEmail('grace@example.com')->exists());
    }

    public function test_the_step_after_adding_gives_the_link_of_that_user(): void
    {
        $this->freezeSecond();

        $command = new AddUserCommand('Grace', 'Hopper', 'grace@example.com');
        $grace = $this->asActor($this->owner, fn (): User => $this->dispatch($command));

        $this->assertDialog(route('users.index'), self::linkStep($grace), fn (AssertableInertia $page) => $page
            ->where('dialog.openedAs.recordId', $grace->id)
            ->where('dialog.user.id', $grace->id)
            ->where('dialog.user.joinHref', $this->linkOf($grace)));
    }

    public function test_adding_a_user_asks_for_the_password_first(): void
    {
        $this->sendForm(['firstName' => 'Grace', 'email' => 'grace@example.com'])
            ->assertStatus(423)
            ->assertJsonPath('action', __('core.requests.users.add', ['name' => 'Grace']));

        $this->assertFalse(User::query()->withEmail('grace@example.com')->exists());
    }

    /**
     * Sends the form of the first step and confirms the password.
     *
     * @param  array<string, string>  $user
     * @return TestResponse<Response>
     */
    private function add(array $user): TestResponse
    {
        $question = $this->sendForm($user);

        return $this->confirmPassword($question);
    }

    /**
     * Sends the form of the first step.
     *
     * @param  array<string, string>  $user
     * @return TestResponse<Response>
     */
    private function sendForm(array $user): TestResponse
    {
        $this->openBrowser();

        return $this->from(route('users.index'))->post(route('users.store'), [
            ...$user,
            AddUserRequest::NEXT_DIALOG => DialogReferenceData::to(UserAddedDialog::class)->key,
        ]);
    }

    /**
     * The dialog that takes who to add.
     */
    private static function firstStep(): DialogReferenceData
    {
        return DialogReferenceData::to(AddUserDialog::class);
    }

    /**
     * The dialog with the link of the user.
     */
    private static function linkStep(User $user): DialogReferenceData
    {
        return DialogReferenceData::forRecord(UserAddedDialog::class, $user->id);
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
