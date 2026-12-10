<?php

declare(strict_types=1);

namespace App\Deprecated\Shell;

use App\Deprecated\Processes\Contracts\ProgramClassifier;
use App\Deprecated\Processes\Dtos\ProgramIdentity;

/**
 * The trusted program classifiers, each taking over the programs too complex for a declarative rule.
 *
 * @deprecated
 */
final readonly class ProgramClassifierRegistry
{
    /**
     * @param  list<ProgramClassifier>  $classifiers
     */
    public function __construct(private array $classifiers = []) {}

    /**
     * The classifier that takes this program, or none.
     *
     * @return list<ProgramClassifier>
     */
    public function for(ProgramIdentity $program): array
    {
        $classifiers = array_filter(
            $this->classifiers,
            fn (ProgramClassifier $classifier) => $classifier->classifies($program),
        );

        return array_values(
            $classifiers,
        );
    }
}
