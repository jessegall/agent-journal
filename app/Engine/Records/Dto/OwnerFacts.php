<?php

declare(strict_types=1);

namespace App\Engine\Records\Dto;

/**
 * The relations and audiences a viewer can use to select records by their owner.
 */
final readonly class OwnerFacts
{
    /**
     * @param  string  $viewerId
     * @param  list<string>  $startedIds
     * @param  list<string>  $aboveIds
     * @param  non-empty-list<Audience>  $ownAudiences
     * @param  list<Audience>  $aboveAudiences
     */
    public function __construct(
        private string $viewerId,
        public array $startedIds,
        private array $aboveIds,
        private array $ownAudiences,
        private array $aboveAudiences,
    ) {}

    /**
     * The actors whose records count as the viewer's own.
     *
     * @param  bool  $isPassedDown
     * @return non-empty-list<string>
     */
    public function actorIds(bool $isPassedDown): array
    {
        $own = [$this->viewerId, ...$this->startedIds];

        if ($isPassedDown) {
            return [...$own, ...$this->aboveIds];
        }

        return $own;
    }

    /**
     * The audiences that may share records with this viewer.
     *
     * @param  bool  $isPassedDown
     * @return non-empty-list<Audience>
     */
    public function audiences(bool $isPassedDown): array
    {
        if ($isPassedDown) {
            return [...$this->ownAudiences, ...$this->aboveAudiences];
        }

        return $this->ownAudiences;
    }
}
