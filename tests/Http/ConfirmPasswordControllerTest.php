<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Http\Controllers\Passwords\ConfirmPasswordController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Fixtures\ConfirmedActions\ClearedShelves;
use Tests\Fixtures\ConfirmedActions\ConfirmedActionsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;

#[TestSubject(ConfirmPasswordController::class)]
final class ConfirmPasswordControllerTest extends EngineTestCase
{
    use ConfirmsPasswords;

    private User $user;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ConfirmedActionsDomain::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->makeOwner($this->newActor());

        $this->signInFromPage($this->user->email);
    }

    public function test_a_wrong_password_says_so_and_the_request_waits_on(): void
    {
        $question = $this->clear();

        foreach (['wrong', '', ['secret-words']] as $wrong) {
            $this->post('/confirm-password', ['id' => $question->json('id'), 'password' => $wrong])
                ->assertStatus(422)
                ->assertHeader('Journal-Password', 'refused')
                ->assertJsonPath('errors.password', [__('core.passwords.wrong')]);
        }

        $this->assertSame([], $this->cleared());

        $this->confirmPassword($question)->assertRedirect('/settings');

        $this->assertSame(["Fiction by {$this->user->id}"], $this->cleared());
    }

    public function test_the_right_password_is_refused_after_five_tries_in_a_minute(): void
    {
        $question = $this->clear();

        for ($try = 0; $try < 5; $try++) {
            $this->confirmPassword($question, 'wrong')->assertStatus(422);
        }

        $this->confirmPassword($question)
            ->assertStatus(422)
            ->assertJsonPath('errors.password', [__('core.pages.login.throttled_note')]);

        $this->assertSame([], $this->cleared());

        $this->travel(61)->seconds();

        $this->confirmPassword($question)->assertRedirect('/settings');
    }

    public function test_an_id_of_somebody_else_and_an_unknown_one_are_refused_the_same_way(): void
    {
        $question = $this->clear();

        $other = $this->makeOwner($this->newActor());

        $this->signInFromPage($other->email);

        $ofOther = $this->confirmPassword($question)->assertStatus(410);
        $unknown = $this->sendPassword('nothing')->assertStatus(410);

        $this->assertSame($unknown->json('message'), $ofOther->json('message'));
        $this->assertSame([], $this->cleared());
    }

    public function test_another_session_of_the_same_user_cannot_use_the_id(): void
    {
        $question = $this->clear();

        $this->signInFromPage($this->user->email);

        $this->confirmPassword($question)->assertStatus(410);

        $this->assertSame([], $this->cleared());
    }

    public function test_signing_out_ends_what_waits(): void
    {
        $question = $this->clear();

        $this->post('/logout')->assertRedirect('/login');

        Auth::forgetGuards();

        $this->confirmPassword($question)->assertUnauthorized();

        $this->signInFromPage($this->user->email);

        $this->confirmPassword($question)->assertStatus(410);

        $this->assertSame([], $this->cleared());
    }

    public function test_a_user_who_was_deleted_meanwhile_gets_nothing_done(): void
    {
        $question = $this->clear();

        $this->user->delete();

        $this->confirmPassword($question)->assertUnauthorized();

        $this->assertSame([], $this->cleared());
    }

    public function test_a_changed_password_ends_what_waits(): void
    {
        $question = $this->clear();

        $this->user->password = 'other-secret-words';
        $this->user->save();

        $this->confirmPassword($question)->assertStatus(422);
        $this->confirmPassword($question, 'other-secret-words')->assertStatus(410);

        $this->assertSame([], $this->cleared());
    }

    public function test_the_password_is_not_in_the_request_log_nor_in_the_request_that_goes_on(): void
    {
        $sent = [];

        $this->app->rebinding('request', function ($app, $request) use (&$sent): void {
            $sent[] = $request->getContent().json_encode($request->all());
        });

        $this->confirmPassword($this->clear())->assertRedirect('/settings');

        $this->assertStringNotContainsString('secret-words', (string) array_last($sent));

        foreach (RequestLogEntry::query()->get() as $served) {
            $this->assertStringNotContainsString('secret-words', $served->toJson());
        }
    }

    private function clear(): TestResponse
    {
        $question = $this->from('/settings')->post('/shelf/by-mark', ['shelf' => 'Fiction']);

        Auth::forgetGuards();

        return $question;
    }

    /**
     * @return list<string>
     */
    private function cleared(): array
    {
        return $this->app->make(ClearedShelves::class)->all();
    }
}
