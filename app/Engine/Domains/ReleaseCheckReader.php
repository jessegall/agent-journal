<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\ReleaseCheck;
use App\Engine\Domains\Contracts\ReleaseCheckProvider;
use Illuminate\Contracts\Container\Container;

/**
 * Runs the release checks of every enabled domain.
 */
final readonly class ReleaseCheckReader
{
    public function __construct(
        private DomainRegistry $domains,
        private Container $container,
    ) {}

    /**
     * One line per fault the release ships, from every domain's checks; none when the release is whole.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        foreach ($this->domains->classesOf(ReleaseCheckProvider::class, self::checksOf(...)) as $check) {
            $problems = [
                ...$problems,
                ...$this->checkOf($check)->problems(),
            ];
        }

        return $problems;
    }

    /**
     * The domain's checks of a release.
     *
     * @param  ReleaseCheckProvider  $domain
     * @return list<class-string<ReleaseCheck>>
     */
    private static function checksOf(ReleaseCheckProvider $domain): array
    {
        return $domain->releaseChecks();
    }

    /**
     * The check of the class.
     *
     * @param  class-string<ReleaseCheck>  $class
     * @return ReleaseCheck
     */
    private function checkOf(string $class): ReleaseCheck
    {
        return $this->container->make($class);
    }
}
