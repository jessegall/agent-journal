<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * @return array{values: array<string, mixed>, valuesNotGiven: int, components: list<string>}
     */
    public function of(Artifact $system, int $version): array
    {
        $held = $this->index->of($system, $version);

        return [
            'values' => $held['values'],
            'valuesNotGiven' => $held['valuesNotGiven'],
            'components' => array_map($this->lineOf(...), $held['parts']),
        ];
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
        foreach ($this->index->of($system, $version)['rulesText'] as $text) {
            return new Some($text);
        }

        return new None();
    }

    /**
     * The name of a component with its own classes.
     *
     * @param  array{name: string, classes: list<string>}  $part
     * @return string
     */
    private function lineOf(array $part): string
    {
        if ($part['classes'] === []) {
            return $part['name'];
        }

        return $part['name'].' .'.implode(' .', $part['classes']);
    }
}
