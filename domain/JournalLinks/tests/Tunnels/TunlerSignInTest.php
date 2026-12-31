<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Exceptions\SignInRefused;
use Domain\JournalLinks\Tunnels\Tunler;
use Domain\JournalLinks\Tunnels\TunlerServer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Signing in at a Tunler server, which answers here as version 0.2.2 of its own source does.
 */
#[TestSubject(TunlerServer::class)]
final class TunlerSignInTest extends EngineTestCase
{
    private const string VERSION = 'https://tunnel.example/_tunler/version';

    private const string LOGIN = 'https://tunnel.example/_tunler/login';

    private const string DOMAINS = 'https://tunnel.example/_tunler/domains';

    public function test_a_known_account_gets_a_secret_of_its_own_for_this_journal(): void
    {
        $this->serverAnswers(['secret' => 'made-for-the-journal']);

        $signIn = $this->signIn(['username' => ' Smith ']);

        $this->assertSame('made-for-the-journal', $signIn->key);
        $this->assertSame('smith', $signIn->details->username->get());
        $this->assertSame('tunnel.example', $signIn->details->server->get());
        $this->assertFalse($signIn->isKeyShared);

        Http::assertSent(static fn (Request $request): bool => $request->url() === self::LOGIN && $request->data() === [
            'username' => 'smith',
            'password' => 'bikes-and-parts',
        ]);
    }

    public function test_a_new_account_is_made_with_the_password_of_the_server(): void
    {
        $this->serverAnswers(['secret' => 'made-for-the-journal']);

        $this->signIn(['master_password' => 'of-the-server']);

        Http::assertSent(static fn (Request $request): bool => (
            $request->url() === self::LOGIN && $request['master_password'] === 'of-the-server'
        ));
    }

    #[TestWith(['', 302])]
    #[TestWith(['{"name":"shop"}', 200])]
    #[TestWith(['{"version":"1"}', 404])]
    #[TestWith(['<html>A shop</html>', 200])]
    public function test_a_password_never_goes_to_an_address_that_is_no_tunler(string $body, int $status): void
    {
        Http::fake([self::VERSION => Http::response($body, $status, ['Location' => self::LOGIN])]);

        $this->assertSame(['server' => __('journal-links.tunler.refused.no_server')], $this->refusalOf([]));

        Http::assertSentCount(1);
        Http::assertNotSent(static fn (Request $request): bool => str_contains($request->body(), 'bikes-and-parts'));
    }

    public function test_a_server_that_does_not_answer_is_not_reached(): void
    {
        Http::fake([self::VERSION => Http::failedConnection()]);

        $this->assertSame(['server' => __('journal-links.tunler.refused.not_reached')], $this->refusalOf([]));
    }

    /**
     * @param  array<string, string>  $extra
     * @param  int  $status
     * @param  string  $code
     * @param  string  $field
     * @param  string  $key
     */
    #[TestWith([[], 409, '', 'username', 'journal-links.tunler.refused.taken'])]
    #[TestWith([[], 500, '', 'server', 'journal-links.tunler.refused.not_reached'])]
    #[TestWith([[], 403, '', 'username', 'journal-links.tunler.refused.not_allowed'])]
    #[TestWith([[], 429, '', 'password', 'journal-links.tunler.refused.try_later'])]
    #[TestWith([[], 400, '', 'password', 'journal-links.tunler.refused.too_short'])]
    #[TestWith([[], 401, '', 'password', 'journal-links.tunler.refused.taken_or_wrong'])]
    #[TestWith([[], 401, 'master_password_required', 'master_password', 'core.sign_in.needed'])]
    #[TestWith([['master_password' => 'a-guess'], 401, '', 'master_password', 'journal-links.tunler.refused.wrong'])]
    #[TestWith([['master_password' => 'a-guess'], 429, '', 'master_password', 'journal-links.tunler.refused.try_later'])]
    public function test_each_refusal_stands_at_its_field_and_nothing_is_sent_again(
        array $extra,
        int $status,
        string $code,
        string $field,
        string $key,
    ): void {
        $answer = [
            'error' => 'no',
            'code' => $code,
        ];

        $this->serverAnswers($answer, $status);

        $this->assertSame([$field => __($key, ['count' => 4])], $this->refusalOf($extra));

        Http::assertSentCount(2);
    }

    public function test_wrong_characters_in_a_user_name_are_refused_before_anything_is_sent(): void
    {
        Http::fake();

        $refusal = $this->refusalOf(['username' => 'two words']);

        $this->assertSame(['username' => 'Letters, digits and . _ @ + -'], $refusal);

        Http::assertNothingSent();
    }

    public function test_a_pasted_secret_is_tried_and_stays_shared_with_where_it_came_from(): void
    {
        Http::fake([
            self::VERSION => Http::response(['version' => 'v0.2.2']),
            self::DOMAINS => Http::sequence()->push(['domains' => []])->push(['error' => 'no'], 401),
        ]);

        $answers = new SignInAnswers([
            'server' => 'tunnel.example',
            'secret' => 'from-my-computer',
        ]);

        $tunler = $this->app->make(Tunler::class);
        $signIn = $tunler->signIn($answers);

        $this->assertSame('from-my-computer', $signIn->key);
        $this->assertTrue($signIn->isKeyShared);

        Http::assertSent(static fn (Request $request): bool => (
            $request->header('X-Tunler-Secret') === ['from-my-computer']
        ));

        $this->assertThrows(static fn () => $tunler->signIn($answers), SignInRefused::class, __('journal-links.tunler.refused.wrong'));
    }

    /**
     * Has the server be a Tunler that answers a login like this.
     *
     * @param  array<string, string>  $answer
     * @param  int  $status
     */
    private function serverAnswers(array $answer, int $status = 200): void
    {
        Http::fake([
            self::VERSION => Http::response(['version' => 'v0.2.2']),
            self::LOGIN => Http::response($answer, $status, ['Retry-After' => '185']),
        ]);
    }

    /**
     * Signs in at the server, with these answers beside or in place of the usual ones.
     *
     * @param  array<string, string>  $answers
     * @return SignIn
     */
    private function signIn(array $answers): SignIn
    {
        return $this->app->make(Tunler::class)->signIn(new SignInAnswers([
            'server' => 'tunnel.example',
            'username' => 'smith',
            'password' => 'bikes-and-parts',
            ...$answers,
        ]));
    }

    /**
     * The words of the refusal by its field.
     *
     * @param  array<string, string>  $answers
     * @return array<string, string>
     */
    private function refusalOf(array $answers): array
    {
        try {
            $this->signIn($answers);
        } catch (SignInRefused $refused) {
            return [$refused->field()->get() => $refused->getMessage()];
        }

        $this->fail('The sign-in was not refused.');
    }
}
