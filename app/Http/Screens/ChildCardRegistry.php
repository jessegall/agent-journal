<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\ChildPlace;
use App\Http\Screens\Data\ChildCardData;
use App\Http\Screens\Exceptions\ChildScreenRefused;
use Illuminate\Container\Attributes\Scoped;
use Inertia\OptionalProp;
use Override;

/**
 * The floating cards the domains that run list, by the page they open over.
 */
#[Scoped]
final readonly class ChildCardRegistry implements Contracts\ChildCardRegistry
{
    /**
     * The cards by the page they open over.
     */
    private ChildrenByParent $children;

    /**
     * @param  Journal  $journal
     *
     * @throws ChildScreenRefused
     */
    public function __construct(Journal $journal)
    {
        $this->children = ChildrenByParent::withAttribute($journal, ChildCard::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(string $parent, array $parameters, Option $openKey = new None()): array
    {
        return array_map(
            ChildCardData::ofCard(?, $parameters, $openKey),
            $this->children->of($parent),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function badgesOf(string $parent): array
    {
        $badges = [];

        foreach ($this->children->of($parent) as $card) {
            $badges[ChildPlace::of($card)->key] = $card::from([])->badge();
        }

        return $badges;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function badgeSignalsOf(string $parent): array
    {
        $signals = array_map(
            static fn (string $card): array => $card::from([])->badgeSignals(),
            $this->children->of($parent),
        );

        return array_values(array_unique(array_merge(...$signals)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contentsOf(string $parent): array
    {
        $contents = [];

        foreach ($this->children->of($parent) as $card) {
            $contents[ChildPlace::of($card)->key] = new OptionalProp(static fn (): CardObject => $card::from([]));
        }

        return $contents;
    }
}
