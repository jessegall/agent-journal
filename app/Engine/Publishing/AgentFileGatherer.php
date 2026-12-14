<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Instructions\InstructionFileSource;
use App\Engine\Publishing\Contracts\AgentFile;
use App\Engine\Publishing\Contracts\AgentFileSource;
use App\Engine\Publishing\Contracts\AgentFileSourceProvider;
use App\Engine\Publishing\Dtos\PublicationRequest;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use Illuminate\Contracts\Container\Container;

/**
 * Collects the files every source gives an agent, the engine's own and those of enabled domains, each destination once.
 */
final readonly class AgentFileGatherer
{
    /**
     * The sources the engine registers itself, so their files stay when a domain is off.
     */
    private const array ENGINE_SOURCES = [
        InstructionFileSource::class,
    ];

    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * The agent's files by destination; refused when two claim one destination, also when they differ only in capitals.
     *
     * @param  PublicationRequest  $request
     * @return list<AgentFile>
     */
    public function filesFor(PublicationRequest $request): array
    {
        $files = [];

        foreach ($this->sources() as $source) {
            array_push($files, ...$source->filesFor($request));
        }

        self::assertDestinationsUnique($files);

        return $files;
    }

    /**
     * Refuses two files that claim one destination, also when they differ only in capitals.
     *
     * @param  list<AgentFile>  $files
     * @return void
     */
    private static function assertDestinationsUnique(array $files): void
    {
        $claimed = [];

        foreach ($files as $file) {
            $key = strtolower($file->destination()->key());

            if (array_key_exists($key, $claimed)) {
                throw PublicationRefused::duplicate($file->destination()->relative);
            }

            $claimed[$key] = true;
        }
    }

    /**
     * The engine's sources, then those of every enabled domain.
     *
     * @return list<AgentFileSource>
     */
    private function sources(): array
    {
        $domainSources = $this->domains->classesOf(AgentFileSourceProvider::class, self::sourcesOf(...));

        return array_map($this->container->make(...), [...self::ENGINE_SOURCES, ...$domainSources]);
    }

    /**
     * The sources a domain lists.
     *
     * @param  AgentFileSourceProvider  $domain
     * @return list<class-string<AgentFileSource>>
     */
    private static function sourcesOf(AgentFileSourceProvider $domain): array
    {
        return $domain->agentFileSources();
    }
}
