<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Dto\SystemStanding;
use Domain\Artifacts\Models\Artifact;

/**
 * Reads where a design system is chosen and what of it waits for a person.
 */
final readonly class SystemStandings
{
    public function __construct(private DesignSystemService $choosing, private SystemCatalog $catalog) {}

    public function of(Artifact $system, Actor $person): SystemStanding
    {
        $choices = $this->choosing->allOf($system->id);
        $mine = $this->choosing->changeableAmong($person, $choices);
        $rulesTaken = $this->catalog->of($system, $system->version)['rulesTaken'];

        return new SystemStanding($choices, $mine, $system->version, $rulesTaken);
    }
}
