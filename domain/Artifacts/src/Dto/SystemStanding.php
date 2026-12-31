<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use Domain\Artifacts\Models\ArtifactSystemChoice;

/**
 * Where a design system is chosen, as one person sees it: every choice and those the person may change.
 */
final readonly class SystemStanding
{
    /**
     * @param  list<ArtifactSystemChoice>  $choices  every choice of the system
     * @param  list<ArtifactSystemChoice>  $mine  those the person may change
     * @param  int  $version  the newest version of the system
     * @param  bool  $rulesTaken  whether the rules of that version can be approved
     */
    public function __construct(
        public array $choices,
        public array $mine,
        public int $version,
        public bool $rulesTaken,
    ) {}

    /**
     * The choices that agents get their version of: the person's own, or else every one.
     *
     * @return list<ArtifactSystemChoice>
     */
    public function shown(): array
    {
        if ($this->mine === []) {
            return $this->choices;
        }

        return $this->mine;
    }

    /**
     * The oldest version the person uses while a newer one is there; 0 when none waits.
     */
    public function versionBehind(): int
    {
        $used = [];

        foreach ($this->mine as $choice) {
            if ($choice->version < $this->version) {
                $used[] = $choice->version;
            }
        }

        return $this->lowestUsed($used);
    }

    /**
     * Whether the person uses the newest version somewhere and has not approved its rules.
     */
    public function isWaitingForYes(): bool
    {
        $waiting = array_filter(
            $this->mine,
            fn (ArtifactSystemChoice $choice): bool => $choice->version === $this->version
                && ! $choice->hasApprovedRules(),
        );

        return $waiting !== [] && $this->rulesTaken;
    }

    /**
     * Whether the person has something to decide.
     */
    public function asks(): bool
    {
        return $this->versionBehind() > 0 || $this->isWaitingForYes();
    }

    /**
     * The newest version whose rules were approved somewhere; 0 when none were.
     */
    public function approvedVersion(): int
    {
        $approved = 0;

        foreach ($this->shown() as $choice) {
            $approved = max($approved, $choice->rules_version->getOrElse(0));
        }

        return $approved;
    }

    /**
     * The lowest number used.
     *
     * @param  list<int>  $used
     * @return int
     */
    private function lowestUsed(array $used): int
    {
        if ($used === []) {
            return 0;
        }

        return min($used);
    }
}
