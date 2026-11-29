<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Bus\Contracts\CommandBus;
use App\Models\Projects\ProjectImport;
use App\Projects\Commands\ImportProject\ImportProjectCommand;
use App\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use App\Projects\Contracts\HostAddresses;
use App\Projects\Exceptions\ProjectImportRefused;
use App\Projects\Exceptions\UnsafeRepository;
use App\Support\ActorReference;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner loads a public repository once per request key, an address that would reach a sign-in, this machine or a
 * private network is refused by its category alone, and only the owner's failed import is tried again (stories
 * 'Double submit', 'Reject an unsafe URL', 'Retry network failure').
 */
#[TestsCommand(ImportProjectCommand::class)]
final class ImportProjectTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(HostAddresses::class, new class implements HostAddresses
        {
            public function of(string $hostName): array
            {
                return match ($hostName) {
                    'github.com' => ['140.82.121.3'],
                    'intranet.example' => ['10.0.0.8'],
                    'localhost' => ['127.0.0.1'],
                    'ipv6-local.example' => ['fe80::1'],
                    default => [],
                };
            }
        });
        $this->journal->owner()->enrollContainedHost('Box', [base_path()]);
    }

    public function test_the_same_key_twice_is_one_import_and_another_address_under_it_conflicts(): void
    {
        $first = $this->import('key-1', 'https://github.com/acme/shop.git');
        $again = $this->import('key-1', 'https://github.com/acme/shop.git');

        $this->assertSame([$first, 1, 'https://github.com/acme/shop.git'], [
            $again,
            ProjectImport::query()->count(),
            ProjectImport::query()->sole()->repository,
        ]);
        $this->journal->assertRefused(
            ProjectImportRefused::class,
            fn () => $this->import('key-1', 'https://github.com/acme/other.git'),
        );
    }

    #[DataProvider('unsafeAddresses')]
    public function test_an_unsafe_address_is_refused_without_repeating_it(string $address, string $reason): void
    {
        $this->journal->assertRefused(
            UnsafeRepository::class,
            fn () => $this->import('key-1', $address),
            fn (UnsafeRepository $refusal) => $this->assertSame(
                [$reason, false],
                [$refusal->getMessage(), str_contains($refusal->getMessage(), 'secret')],
            ),
        );
        $this->assertSame(0, ProjectImport::query()->count());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unsafeAddresses(): array
    {
        return [
            'plain http' => ['http://github.com/acme/shop.git', UnsafeRepository::notHttps()->getMessage()],
            'ssh' => ['git@github.com:acme/shop.git', UnsafeRepository::notHttps()->getMessage()],
            'a local path' => ['/srv/repos/shop.git', UnsafeRepository::notHttps()->getMessage()],
            'a sign-in' => [
                'https://bot:secret@github.com/acme/shop.git',
                UnsafeRepository::carriesCredentials()->getMessage(),
            ],
            'a token in the query' => [
                'https://github.com/acme/shop.git?token=secret',
                UnsafeRepository::carriesCredentials()->getMessage(),
            ],
            'a private network' => ['https://intranet.example/shop.git', UnsafeRepository::notPublic()->getMessage()],
            'this machine' => ['https://localhost/shop.git', UnsafeRepository::notPublic()->getMessage()],
            'a link-local IPv6' => ['https://ipv6-local.example/shop.git', UnsafeRepository::notPublic()->getMessage()],
            'an unknown host' => ['https://nowhere.example/shop.git', UnsafeRepository::notPublic()->getMessage()],
        ];
    }

    public function test_only_the_owners_failed_import_is_tried_again(): void
    {
        $id = $this->import('key-1', 'https://github.com/acme/shop.git');
        $this->journal->assertRefused(ProjectImportRefused::class, fn () => $this->retry($id));

        ProjectImport::query()->findOrFail($id)->recordFailure('network unreachable');
        $this->retry($id);

        $this->assertSame(2, ProjectImport::query()->findOrFail($id)->attempt);
        $other = ProjectImport::reserve(
            ActorReference::forUser('01JOTHEROWNER0000000000001'),
            'key-2',
            'https://github.com/acme/shop.git',
            ProjectImport::query()->findOrFail($id)->host_id,
        );
        $other->recordFailure('network unreachable');
        $this->journal->assertRefused(ProjectImportRefused::class, fn () => $this->retry($other->id));
    }

    private function import(string $key, string $address): string
    {
        return $this->app->make(CommandBus::class)->run(new ImportProjectCommand($key, $address));
    }

    private function retry(string $id): void
    {
        $this->app->make(CommandBus::class)->run(new RetryProjectImportCommand($id));
    }
}
