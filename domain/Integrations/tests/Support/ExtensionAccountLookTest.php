<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Extensions\Dto\ExtensionFetchNote;
use App\Engine\Extensions\Enums\ExtensionFetchState;
use App\Engine\Extensions\ExtensionAccountLook;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Support\FetchKeyKeeper;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionAccountLook::class)]
final class ExtensionAccountLookTest extends EngineTestCase
{
    use PlaysGitServer;
    use SeedsAccounts;
    use SeedsIntegrations;

    private const string LINK = 'https://github.com/octo-test/hello';

    /**
     * Who the container was let in as, each time it was started.
     *
     * @var list<string>
     */
    private array $readAs = [];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->playGitServer();
        $this->fakeGithub();
    }

    public function test_a_public_repository_is_read_as_anyone_without_a_question(): void
    {
        $actorId = $this->userWithAccounts(['Second']);

        $this->repositoryOpensTo([RemoteSettingsReader::ANYONE]);

        $this->look($actorId);

        $this->assertSame(ExtensionFetchState::Found, $this->noteOf($actorId)->state);
        $this->assertSame([RemoteSettingsReader::ANYONE], array_values(array_unique($this->readAs)));
        $this->assertTrue(ExtensionVersion::query()->sole()->read_account_id->isEmpty());
    }

    public function test_the_one_account_that_can_read_a_private_one_is_used_without_a_question(): void
    {
        $actorId = $this->userWithAccounts(['First', 'Second']);
        $second = $this->idOfAccount($actorId, 'Second');

        $this->repositoryOpensTo([$second]);

        $this->look($actorId);

        $this->assertSame(ExtensionFetchState::Found, $this->noteOf($actorId)->state);
        $this->assertSame($second, ExtensionVersion::query()->sole()->read_account_id->get());
    }

    public function test_with_two_that_can_read_it_the_user_is_asked_and_the_pick_is_used(): void
    {
        $actorId = $this->userWithAccounts(['First', 'Second']);
        $second = $this->idOfAccount($actorId, 'Second');

        $this->repositoryOpensTo([$this->idOfAccount($actorId, 'First'), $second]);

        $this->look($actorId);

        $this->assertSame(ExtensionFetchState::Choose, $this->noteOf($actorId)->state);
        $this->assertCount(2, $this->noteOf($actorId)->choices);
        $this->assertSame(0, ExtensionVersion::query()->count());

        $this->look($actorId, $second);

        $this->assertSame($second, ExtensionVersion::query()->sole()->read_account_id->get());
    }

    public function test_one_that_no_account_can_read_is_not_found_with_those_that_were_tried(): void
    {
        $actorId = $this->userWithAccounts(['First']);

        $this->repositoryOpensTo([]);

        $this->look($actorId);

        $this->assertSame(ExtensionFetchState::Missing, $this->noteOf($actorId)->state);
        $this->assertCount(1, $this->noteOf($actorId)->accounts);
    }

    /**
     * @param  list<string>  $names
     * @return string
     */
    private function userWithAccounts(array $names): string
    {
        $user = $this->actor();

        foreach ($names as $name) {
            $this->namedAccount($user, $name, "token-of-{$name}-for-tests");
        }

        return $user->actorId();
    }

    private function idOfAccount(string $actorId, string $name): string
    {
        $accounts = $this->app->make(RemoteSettingsReader::class)->accountsFor(self::LINK, $actorId);

        return array_find($accounts, static fn ($account): bool => $account->name === $name)->id;
    }

    /**
     * Has the repository answer only those who come in with one of these accounts.
     *
     * @param  list<string>  $open
     */
    private function repositoryOpensTo(array $open): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            function (ShortLivedContainer $container) use ($open): ContainerResult {
                $environment = $container->start->environment;
                $header = $environment->valueOf('GIT_CONFIG_VALUE_0')->getOrElse('');
                $key = Str::after((string) base64_decode(Str::after($header, 'Basic '), true), ':');
                $caller = $this->app->make(FetchKeyKeeper::class)->callerWith($key)->get();

                $this->readAs[] = $readAs = $caller->onlyAccount->getOrElse('all');

                if (! in_array($readAs, $open, true)) {
                    return new ContainerResult(new Some(0), "result\tunreachable\n");
                }

                if ($environment->has('LIST_TAGS')) {
                    return new ContainerResult(new Some(0), "result\ttags\n");
                }

                $files = "file\tcomposer.json\t".base64_encode('{}');

                $output = "commit\t".str_repeat('a', 40)."\n{$files}\nresult\tstaged\n";

                return new ContainerResult(new Some(0), $output);
            },
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }

    private function look(string $actorId, string $picked = ''): void
    {
        $this->app->make(ExtensionAccountLook::class)->look(
            self::LINK,
            RepositoryLink::read(self::LINK)->get(),
            $actorId,
            asked: new Some('press'),
            accountId: $picked === '' ? new None() : new Some($picked),
        );
    }

    private function noteOf(string $actorId): ExtensionFetchNote
    {
        return $this->app->make(ExtensionFetchNotes::class)->of($actorId)->get();
    }
}
