<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\JournalOwners;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Passwords\PasswordRule;
use Illuminate\Cache\ArrayStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\ConfirmedActions\ClearedShelves;
use Tests\Fixtures\ConfirmedActions\Commands\ClearShelf\ClearShelfCommand;
use Tests\Fixtures\ConfirmedActions\ConfirmedActionsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;

/**
 * Every way to ask for the password first, on made-up routes of a domain.
 */
#[TestSubject(PasswordRule::class)]
final class PasswordRuleTest extends EngineTestCase
{
    use ConfirmsPasswords;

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

        $this->openBrowser();
    }

    /**
     * The address of each way, and the name of the action its question shows.
     *
     * @return array<string, array{string, string}>
     */
    public static function ways(): array
    {
        return [
            'a middleware on the route' => ['/shelf/by-middleware', 'Cancel'],
            'an attribute on a form request it extends' => ['/shelf/by-mark', 'Cancel'],
            'an interface of the form request' => ['/shelf/by-interface', 'Clear Fiction'],
            'an attribute on a command' => ['/actions/ClearShelfCommand', 'Cancel'],
        ];
    }

    /**
     * The address of each way.
     *
     * @return array<string, array{string}>
     */
    public static function addresses(): array
    {
        return array_map(static fn (array $way): array => [$way[0]], self::ways());
    }

    #[DataProvider('ways')]
    public function test_it_asks_for_the_password_first_and_then_runs_once_as_the_user(string $address, string $action): void
    {
        $owner = $this->actingOwner();

        $question = $this->from('/settings')->post($address, ['shelf' => 'Fiction']);

        $question->assertStatus(423)->assertJson([
            'title' => __('core.passwords.title'),
            'action' => $action,
        ]);

        $this->assertSame([], $this->cleared());

        $this->confirmPassword($question)->assertRedirect('/settings')->assertHeaderMissing('Journal-Password');

        $this->assertSame(["Fiction by {$owner->actorId()}"], $this->cleared());

        $this->sendPassword($question->json('id'))->assertStatus(410);

        $this->assertCount(1, $this->cleared());
    }

    #[DataProvider('addresses')]
    public function test_who_may_not_do_it_is_refused_before_the_password(string $address): void
    {
        $this->actor();

        $this->post($address, ['shelf' => 'Fiction'])->assertNotFound();

        $this->assertNothingKept();
    }

    public function test_what_was_sent_is_checked_before_the_password(): void
    {
        $this->actingOwner();

        foreach (['by-middleware', 'by-mark', 'by-interface'] as $way) {
            $this->post("/shelf/{$way}", ['shelf' => str_repeat('a', 21)])->assertSessionHasErrors('shelf');
        }

        $this->post(ReaderActionAddress::withoutRecord(ClearShelfCommand::class))->assertRedirect();

        $this->assertNothingKept();
    }

    #[DataProvider('addresses')]
    public function test_a_program_with_a_token_never_gets_through(string $address): void
    {
        $this->actingOwner();

        $this->withToken('a-token')->post($address, ['shelf' => 'Fiction'])->assertForbidden();

        $this->assertNothingKept();
    }

    public function test_what_is_kept_is_encrypted_and_goes_after_five_minutes(): void
    {
        $this->actingOwner();

        $question = $this->clear();

        $this->assertStringNotContainsString('Fiction', json_encode($this->keptContents(), JSON_THROW_ON_ERROR));

        $this->travel(5)->minutes();
        $this->travel(1)->seconds();

        $this->confirmPassword($question)->assertStatus(410);

        $this->assertSame([], $this->cleared());
    }

    public function test_a_field_named_as_a_password_is_never_kept(): void
    {
        $this->actingOwner();

        $this->post('/shelf/by-mark', [
            'shelf' => 'Fiction',
            'password' => 'secret-words',
            'door' => ['newPassword' => 'secret-words', 'color' => 'red'],
        ])->assertStatus(423);

        $key = array_key_first($this->keptContents());
        $content = Crypt::decryptString(Cache::get($key));

        $this->assertStringNotContainsString('secret-words', $content);
        $this->assertStringContainsString('Fiction', $content);
        $this->assertStringContainsString('red', $content);
    }

    public function test_a_request_that_is_too_large_is_refused_and_not_kept(): void
    {
        $this->actingOwner();

        $this->post('/shelf/by-mark', [
            'shelf' => 'Fiction',
            'note' => str_repeat('a', 65_536),
        ])->assertStatus(413);

        $this->assertNothingKept();
    }

    public function test_the_notice_of_the_action_reaches_the_page_it_goes_back_to(): void
    {
        $this->actingOwner();

        $this->confirmPassword($this->clear())->assertInertiaFlash('notice', 'Cleared');
    }

    public function test_a_page_and_a_request_with_files_are_a_mistake_of_the_developer(): void
    {
        $this->actingOwner();

        $this->get('/shelf/by-middleware?shelf=Fiction')->assertServerError();
        $this->post('/shelf/unnamed', ['shelf' => 'Fiction'])->assertServerError();

        $this->post('/shelf/by-mark', [
            'shelf' => 'Fiction',
            'photo' => UploadedFile::fake()->create('shelf.png'),
        ])->assertServerError();

        $this->assertNothingKept();
    }

    public function test_the_rights_are_checked_again_when_the_action_goes_on(): void
    {
        $user = $this->actingOwner();
        $question = $this->clear();

        $this->app['db']->table('users')->where('id', $user->actorId())->update(['is_owner' => false]);
        $this->app->make(JournalOwners::class)->forget();

        Auth::setUser($user->refresh());

        $this->confirmPassword($question)->assertNotFound();

        $this->assertSame([], $this->cleared());
    }

    private function clear(): TestResponse
    {
        return $this->from('/settings')->post('/shelf/by-mark', ['shelf' => 'Fiction']);
    }

    /**
     * @return list<string>
     */
    private function cleared(): array
    {
        return $this->app->make(ClearedShelves::class)->all();
    }

    private function assertNothingKept(): void
    {
        $this->assertSame([], $this->keptContents());
        $this->assertSame([], $this->cleared());
    }

    /**
     * @return array<string, mixed>
     */
    private function keptContents(): array
    {
        $store = Cache::getStore();

        assert($store instanceof ArrayStore);

        return array_filter(
            $store->all(),
            static fn (string $key): bool => str_contains($key, 'kept-request.'),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
