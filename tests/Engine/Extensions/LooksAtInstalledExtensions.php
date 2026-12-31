<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Extensions\Commands\KeepExtensionTables\KeepExtensionTablesCommand;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\Some;

/**
 * Installs extensions and answers for their repositories.
 */
trait LooksAtInstalledExtensions
{
    use SeedsExtensions;

    /**
     * The environment of each container that was started.
     *
     * @var list<array<string, string>>
     */
    private array $asked = [];

    /**
     * Installs version 1.0.0 of each extension, whose commit is forty times "a".
     *
     * @param  list<string>  $keys
     * @return list<Extension>
     */
    private function installed(array $keys): array
    {
        $owner = $this->actingOwner();
        $versions = [];

        foreach ($keys as $key) {
            $versions[$key] = $this->keptVersion($key, addedBy: $owner->actorId());
        }

        $this->installsList($versions);

        foreach ($versions as $version) {
            $this->dispatch(new KeepExtensionTablesCommand($version->id, []));
        }

        return array_map(
            static fn (string $key): Extension => Extension::query()->forPackage("acme/{$key}")->firstOrFail(),
            $keys,
        );
    }

    /**
     * Has each repository answer with this commit and these tags; no commit means it does not answer.
     *
     * @param  array<string, string>  $tags  the commit by the name of each tag
     */
    private function repositoryStandsAt(string $commit, array $tags = []): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            function (ShortLivedContainer $container) use ($commit, $tags): ContainerResult {
                $environment = $container->start->environment;
                $ref = $environment->valueOf('BRANCH_REF')->getOrElse('HEAD');

                $this->asked[] = [
                    'ref' => $ref,
                    'repository' => $environment->valueOf('REPOSITORY')->getOrElse(''),
                ];

                if ($commit === '') {
                    return new ContainerResult(new Some(1), '');
                }

                $lines = ["{$commit}\t{$ref}"];

                foreach ($tags as $name => $tagged) {
                    $lines[] = "{$tagged}\trefs/tags/{$name}";
                }

                return new ContainerResult(new Some(0), implode("\n", [...$lines, "result\trefs", '']));
            },
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }
}
