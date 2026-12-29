<?php

declare(strict_types=1);

namespace Tests\Engine\Git;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Data\HostConfigData;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Git\Dto\RepositoryRevision;
use App\Engine\Git\Dto\RepositoryVersion;
use App\Engine\Git\Enums\RevisionType;
use App\Engine\Git\Exceptions\RepositoryRefused;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Git\RepositoryFetcher;
use App\Engine\Options\Some;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RepositoryFetcher::class)]
final class RepositoryFetcherTest extends EngineTestCase
{
    private const string COMMIT = '0123456789012345678901234567890123456789';

    /**
     * @var list<ContainerStart>
     */
    private array $starts = [];

    public function test_the_releases_come_highest_first_and_a_version_with_a_dash_is_none(): void
    {
        $this->containerPrints(implode('', [
            $this->tag('1', 'v1.9.0'),
            $this->tag('2', 'v1.10.0'),
            $this->tag('3', 'v2.0.0-beta'),
            $this->tag('4', 'nightly'),
            $this->tag('5', 'v1.10.0^{}'),
            "result\ttags\n",
        ]));

        $versions = $this->fetcher()->versionsOf($this->address(), $this->actor()->actorId());

        $this->assertSame(
            ['v2.0.0-beta', 'v1.10.0', 'v1.9.0', 'nightly'],
            array_map(static fn (RepositoryVersion $version): string => $version->name, $versions),
        );
        $this->assertSame([false, true, true, false], array_map(
            static fn (RepositoryVersion $version): bool => $version->isRelease(),
            $versions,
        ));
        $this->assertSame(str_repeat('5', 40), $versions[1]->commit);
    }

    public function test_the_files_of_a_commit_come_with_their_contents(): void
    {
        $this->containerPrints(
            "commit\t".self::COMMIT."\nfile\tcomposer.json\t".base64_encode('{}')."\nresult\tstaged\n",
        );

        $fetched = $this->fetcher()->filesOf($this->address(), $this->actor()->actorId());

        $this->assertSame(self::COMMIT, $fetched->commit);
        $this->assertSame(['composer.json' => '{}'], $fetched->files);
    }

    public function test_a_user_reads_through_the_journal_in_a_container_with_a_fixed_room(): void
    {
        $this->containerPrints("result\ttags\n");

        $this->fetcher()->versionsOf($this->address(), $this->actor()->actorId());

        $start = $this->starts[0];

        $this->assertSame('https://github.com/acme/site.git', $start->environment->valueOf('REPOSITORY')->get());
        $this->assertTrue($start->environment->has('GIT_CONFIG_COUNT'));
        $this->assertSame(['journal'], array_keys($start->hosts));
        $this->assertStringContainsString('size=128m', HostConfigData::fromStart($start)->toArray()['Tmpfs']['/tmp']);
        $this->assertSame([], $start->mounts);
    }

    public function test_a_server_without_an_account_is_read_without_the_journal(): void
    {
        $this->containerPrints("result\ttags\n");

        $address = RepositoryAddress::read('https://dev.example.com/team/_git/site')->get();

        $this->fetcher()->versionsOf($address, $this->actor()->actorId());

        $start = $this->starts[0];

        $this->assertSame('https://dev.example.com/team/_git/site', $start->environment->valueOf('REPOSITORY')->get());
        $this->assertFalse($start->environment->has('GIT_CONFIG_COUNT'));
        $this->assertSame([], $start->hosts);
    }

    #[TestWith([RevisionType::Branch, 'next', 'REVISION', 'refs/heads/next'])]
    #[TestWith([RevisionType::Tag, 'v1', 'REVISION', 'refs/tags/v1'])]
    #[TestWith([RevisionType::Commit, self::COMMIT, 'COMMIT', self::COMMIT])]
    public function test_a_revision_is_named_to_git_in_full(
        RevisionType $type,
        string $name,
        string $variable,
        string $value,
    ): void {
        $this->containerPrints("commit\t".self::COMMIT."\nresult\tstaged\n");

        $revision = new Some(new RepositoryRevision($type, $name));

        $this->fetcher()->filesOf($this->address(), $this->actor()->actorId(), $revision);

        $this->assertSame($value, $this->starts[0]->environment->valueOf($variable)->get());
    }

    #[TestWith(["result\tunreachable\n", 'repository.unreachable'])]
    #[TestWith(["result\trefused\ttoo-large\tsrc/a\n", 'repository.too_large'])]
    #[TestWith(["result\trefused\tnot-a-file\tsrc/a\n", 'repository.not_a_file'])]
    #[TestWith(["result\trefused\tunsafe-path\tsrc/a\n", 'repository.unsafe_path'])]
    #[TestWith(['', 'repository.unreachable'])]
    public function test_a_repository_that_cannot_be_read_is_refused(string $printed, string $key): void
    {
        $this->containerPrints($printed);

        try {
            $this->fetcher()->filesOf($this->address(), $this->actor()->actorId());
        } catch (RepositoryRefused $refused) {
            $this->assertSame($key, $refused->refusal);

            return;
        }

        $this->fail('The repository was read.');
    }

    /**
     * Has every container exit well with the output, and keeps how each was started.
     */
    private function containerPrints(string $output): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(function (ShortLivedContainer $container) use ($output) {
            $this->starts[] = $container->start;

            return new ContainerResult(new Some(0), $output);
        });

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }

    /**
     * A tag as Git lists it.
     */
    private function tag(string $digit, string $name): string
    {
        return str_repeat($digit, 40)."\trefs/tags/{$name}\n";
    }

    /**
     * The fetcher under test.
     */
    private function fetcher(): RepositoryFetcher
    {
        return $this->app->make(RepositoryFetcher::class);
    }

    /**
     * A repository at GitHub.
     */
    private function address(): RepositoryAddress
    {
        return RepositoryAddress::on('github.com', 'acme/site')->get();
    }
}
