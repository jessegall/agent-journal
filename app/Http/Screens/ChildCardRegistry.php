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
use Illuminate\Http\Request;
use Inertia\OptionalProp;
use Inertia\Support\Header;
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
        return array_map(ChildCardData::ofCard(?, $parameters, $openKey), $this->children->of($parent));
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
    public function contentsOf(string $parent): OptionalProp
    {
        return new OptionalProp(fn (Request $request): array => $this->requestedContentsOf($parent, $request));
    }

    /**
     * What the cards hold that the request asks for. Inertia sends everything a closure gives, so what the request does not
     * name is left out here.
     *
     * @param  class-string<CardObject>  $parent
     * @param  Request  $request
     * @return array<string, CardObject>
     */
    private function requestedContentsOf(string $parent, Request $request): array
    {
        $names = explode(',', (string) $request->header(Header::PARTIAL_ONLY));
        $contents = [];

        foreach ($this->children->of($parent) as $card) {
            foreach ($card::namedIn($names) as $content) {
                $contents[ChildPlace::of($card)->key] = $content;
            }
        }

        return $contents;
    }
}
