<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\Option;
use Domain\Artifacts\Data\SystemDigestData;
use Domain\Artifacts\Data\SystemPartData;
use Domain\Artifacts\Models\Artifact;

/**
 * What one version of a design system gives an agent that draws with it: its values and the names of its components
 * with their classes, which never change for that version.
 */
final readonly class SystemDigest
{
    public function __construct(private SystemPartIndex $index) {}

    /**
     * The values and components of the version.
     *
     * @param  Artifact  $system
     * @param  int  $version
     * @return SystemDigestData
     */
    public function of(Artifact $system, int $version): SystemDigestData
    {
        $held = $this->index->of($system, $version);
        $components = array_map($this->lineOf(...), $held->parts);

        return new SystemDigestData($held->values, $held->valuesNotGiven, $components);
    }

    /**
     * The rules of the version; none when it has none or they are not taken.
     *
     * @param  Artifact  $system
     * @param  int  $version
     * @return Option<string>
     */
    public function rulesOf(Artifact $system, int $version): Option
    {
        return $this->index->of($system, $version)->rulesText;
    }

    /**
     * The name of a component with its own classes.
     *
     * @param  SystemPartData  $part
     * @return string
     */
    private function lineOf(SystemPartData $part): string
    {
        if ($part->classes === []) {
            return $part->name;
        }

        return $part->name.' .'.implode(' .', $part->classes);
    }
}
