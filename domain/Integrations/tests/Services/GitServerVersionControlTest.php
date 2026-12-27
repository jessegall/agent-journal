<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Services;

use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Exceptions\SignInRefused;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\RepositoryRights;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Services\GitServerVersionControl;
use Domain\Integrations\Support\UserAccess;
use Domain\Integrations\Tests\Support\PlaysGitServer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GitServerVersionControl::class)]
final class GitServerVersionControlTest extends EngineTestCase
{
    use PlaysGitServer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->playGitServer();
    }

    public function test_a_key_that_reads_the_repository_signs_in_to_its_server(): void
    {
        $signIn = $this->service()->signIn($this->values('https://'.self::SERVER.'/'.self::WRITABLE.'.git'));

        $this->assertSame(self::SERVER_KEY, $signIn->key);
        $this->assertSame(self::SERVER, $signIn->details->server->get());
        $this->assertSame(self::SERVER_USER, $signIn->details->username->get());
    }

    #[TestWith(['https://git.example.com:3000/Team/none.git', 'repository', 'not_found'])]
    #[TestWith(['https://git.example.com:3000/site.git', 'repository', 'needs_folder'])]
    #[TestWith(['http://git.example.com/team/site.git', 'repository', 'no_address'])]
    #[TestWith(['https://git.example.com/team/%2e%2e/site.git', 'repository', 'no_address'])]
    #[TestWith(['https://github.com/acme/site.git', 'repository', 'github'])]
    #[TestWith(['https://git.home.example/team/site.git', 'repository', 'home_network'])]
    public function test_an_address_that_does_not_work_is_refused_at_its_field(
        string $address,
        string $field,
        string $reason,
    ): void {
        $this->assertRefused($field, $reason, $this->values($address));

        Http::assertNotSent(static fn (Request $sent): bool => ! str_contains($sent->url(), self::SERVER));
    }

    public function test_a_key_the_server_does_not_take_is_refused_at_its_field(): void
    {
        $values = $this->values('https://'.self::SERVER.'/'.self::WRITABLE.'.git', 'another-key');

        $this->assertRefused('key', 'login', $values);
    }

    #[TestWith([self::WRITABLE, RepositoryRights::Write])]
    #[TestWith([self::READABLE, RepositoryRights::Read])]
    public function test_the_server_says_what_the_account_may_do(string $repository, RepositoryRights $rights): void
    {
        $address = RepositoryAddress::on(self::SERVER, $repository)->get();

        $this->assertSame($rights, $this->service()->rightsOf($this->permit(), $address)->get());
    }

    public function test_a_repository_the_account_does_not_reach_has_no_rights_and_another_server_gets_no_key(): void
    {
        $secret = RepositoryAddress::on(self::SERVER, 'Team/secret')->get();

        $this->assertTrue($this->service()->rightsOf($this->permit(), $secret)->isEmpty());

        $elsewhere = RepositoryAddress::on('git.example.com', self::WRITABLE)->get();

        $this->expectException(IntegrationAccountRefused::class);

        $this->service()->rightsOf($this->permit(), $elsewhere);
    }

    /**
     * The permit of the signed-in user for their account at the server.
     */
    private function permit(): KeyPermit
    {
        $user = $this->actor();

        return $this->app->make(UserAccess::class)->permitFor($user, $this->accountOnServer($user));
    }

    /**
     * What someone fills in.
     */
    private function values(string $address, string $key = self::SERVER_KEY): SignInAnswers
    {
        return new SignInAnswers([
            'repository' => $address,
            'username' => self::SERVER_USER,
            'key' => $key,
        ]);
    }

    /**
     * Asserts that signing in is refused at the field for the reason.
     */
    private function assertRefused(string $field, string $reason, SignInAnswers $values): void
    {
        try {
            $this->service()->signIn($values);
        } catch (SignInRefused $refused) {
            $this->assertSame(__("integrations.git_server.refused.{$reason}"), $refused->getMessage());
            $this->assertSame($field, $refused->field()->get());

            return;
        }

        $this->fail('The sign-in was taken.');
    }

    /**
     * The service with the played server.
     */
    private function service(): GitServerVersionControl
    {
        return $this->app->make(GitServerVersionControl::class);
    }
}
