<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Options\Some;
use Illuminate\Support\Facades\File;
use Mockery;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(LoginFileWriter::class)]
final class RemoveSessionTest extends EngineTestCase
{
    private const string SESSION_ID = '0f9c2d1e-6a55-4a7f-9a55-0c1d2e3f4a5b';

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $this->root]);

        File::ensureDirectoryExists("{$this->root}/one/sessions");

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->root));
    }

    public function test_a_container_removes_the_session_from_the_accounts_that_have_transcripts(): void
    {
        $containers = Mockery::mock(ShortLivedContainerRunner::class);

        $containers->expects('resultWithoutNetwork')
            ->withArgs(fn (string $image, string $file, EnvironmentVariableBag $environment, array $mounts): bool => $environment
                ->valueOf('SESSION_ID')->isSameAs(new Some(self::SESSION_ID))
                && array_map(static fn (Mount $mount): string => $mount->target, $mounts) === ['/accounts/one'])
            ->andReturn(new ContainerResult(new Some(0), ''));

        $this->logins($containers)->removeSession(self::SESSION_ID, ['one', 'two']);

        $this->assertDirectoryDoesNotExist("{$this->root}/two");
    }

    public function test_an_id_that_could_name_other_files_removes_nothing(): void
    {
        $containers = Mockery::mock(ShortLivedContainerRunner::class);

        $containers->expects('resultWithoutNetwork')->never();

        foreach (['', '*', 'jsonl', self::SESSION_ID.'/../*'] as $sessionId) {
            $this->logins($containers)->removeSession($sessionId, ['one']);
        }
    }

    public function test_a_container_that_fails_is_told(): void
    {
        $containers = Mockery::mock(ShortLivedContainerRunner::class);

        $containers->expects('resultWithoutNetwork')->andReturn(new ContainerResult(new Some(1), 'refused'));

        $this->assertThrows(
            fn () => $this->logins($containers)->removeSession(self::SESSION_ID, ['one']),
            AccountRefused::class,
        );
    }

    private function logins(ShortLivedContainerRunner $containers): LoginFileWriter
    {
        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        return $this->app->make(LoginFileWriter::class);
    }
}
