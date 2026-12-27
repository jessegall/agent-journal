<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Options\Some;
use Illuminate\Support\Facades\File;
use Mockery;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LoginFileWriter::class)]
final class LoginFileWriterTest extends EngineTestCase
{
    private const string SESSION_ID = '0f9c2d1e-6a55-4a7f-9a55-0c1d2e3f4a5b';

    private string $root;

    private SeenDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);

        $this->root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $this->root]);

        File::ensureDirectoryExists("{$this->root}/one/sessions");

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->root));
    }

    public function test_the_accounts_that_have_transcripts_are_read_and_only_the_new_one_is_written(): void
    {
        $this->assertTrue($this->fetch(['one', 'two', 'three'], 'two'));

        $start = $this->docker->startedContainers[0];

        $this->assertSame(self::SESSION_ID, $start->environment->valueOf('SESSION_ID')->get());
        $this->assertTrue($start->isOffline);

        $this->assertSame(
            [['/target', false], ['/accounts/one', true]],
            array_map(static fn (Mount $mount): array => [$mount->target, $mount->isReadOnly], $start->mounts),
        );
    }

    public function test_a_session_no_account_has_is_told(): void
    {
        $this->docker->exitCode = 3;

        $this->assertFalse($this->fetch(['one'], 'two'));
    }

    public function test_a_copy_that_fails_is_refused_and_not_taken_for_a_lost_session(): void
    {
        $this->docker->exitCode = 1;

        $this->expectException(AccountRefused::class);

        $this->fetch(['one'], 'two');
    }

    public function test_a_container_removes_the_session_from_the_accounts_that_have_transcripts(): void
    {
        $containers = Mockery::mock(ShortLivedContainerRunner::class);

        $containers->expects('run')
            ->withArgs(static fn (ShortLivedContainer $container): bool => $container->start->isOffline
                && $container->start->environment->valueOf('SESSION_ID')->isSameAs(new Some(self::SESSION_ID))
                && array_column($container->start->mounts, 'target') === ['/accounts/one'])
            ->andReturn(new ContainerResult(new Some(0), ''));

        $this->logins($containers)->removeSession(self::SESSION_ID, ['one', 'two']);

        $this->assertDirectoryDoesNotExist("{$this->root}/two");
    }

    public function test_an_id_that_could_name_other_files_removes_nothing(): void
    {
        $containers = Mockery::mock(ShortLivedContainerRunner::class);

        $containers->expects('run')->never();

        foreach (['', '*', 'jsonl', self::SESSION_ID.'/../*'] as $sessionId) {
            $this->logins($containers)->removeSession($sessionId, ['one']);
        }
    }

    public function test_a_container_that_fails_is_told(): void
    {
        $containers = Mockery::mock(ShortLivedContainerRunner::class);

        $containers->expects('run')->andReturn(new ContainerResult(new Some(1), 'refused'));

        $this->assertThrows(
            fn () => $this->logins($containers)->removeSession(self::SESSION_ID, ['one']),
            AccountRefused::class,
        );
    }

    /**
     * Whether the session of the test is found in the accounts for the new one.
     *
     * @param  list<string>  $accountIds
     * @param  string  $newAccountId
     */
    private function fetch(array $accountIds, string $newAccountId): bool
    {
        return $this->app->make(LoginFileWriter::class)->fetchSession(self::SESSION_ID, $accountIds, $newAccountId);
    }

    private function logins(ShortLivedContainerRunner $containers): LoginFileWriter
    {
        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        return $this->app->make(LoginFileWriter::class);
    }
}
