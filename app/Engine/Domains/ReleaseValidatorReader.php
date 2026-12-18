<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\ReleaseValidator;
use App\Engine\Domains\Contracts\ReleaseValidatorProvider;
use Illuminate\Contracts\Container\Container;

/**
 * Runs the release checks of every enabled domain.
 */
final readonly class ReleaseValidatorReader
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

        foreach ($this->domains->classesOf(ReleaseValidatorProvider::class, self::validatorsOf(...)) as $validator) {
            $problems = [
                ...$problems,
                ...$this->validatorOf($validator)->problems(),
            ];
        }

        return $problems;
    }

    /**
     * The domain's checks of a release.
     *
     * @param  ReleaseValidatorProvider  $domain
     * @return list<class-string<ReleaseValidator>>
     */
    private static function validatorsOf(ReleaseValidatorProvider $domain): array
    {
        return $domain->releaseValidators();
    }

    /**
     * The check of the class.
     *
     * @param  class-string<ReleaseValidator>  $class
     * @return ReleaseValidator
     */
    private function validatorOf(string $class): ReleaseValidator
    {
        return $this->container->make($class);
    }
}
