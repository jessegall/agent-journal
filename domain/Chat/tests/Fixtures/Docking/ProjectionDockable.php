<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures\Docking;

use App\Http\Navigation\Enums\Icon;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\Stack;
use Domain\Chat\Support\Cards\Subtitle;

/**
 * A source whose id says what its card is: a large one near the card's byte budget, one with a element that cannot be
 * written, or a small one.
 */
final readonly class ProjectionDockable implements Dockable
{
    public const int LARGE_TEXT_CHARACTERS = 30_000;

    public function __construct(private string $id) {}

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity($this->id);
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $header = new DockHeader($this->id, Icon::File);
        $line = new Subtitle('line', "Fixture {$this->id}");

        return match (true) {
            str_starts_with($this->id, 'large-') => DockCard::named($header, Stack::of(
                'root',
                $line,
                new Subtitle('text', str_repeat('x', self::LARGE_TEXT_CHARACTERS)),
            )),
            str_starts_with($this->id, 'broken-') => DockCard::named($header, Stack::of('root', $line, new UnmappedElement())),
            default => DockCard::named($header, Stack::of('root', $line)),
        };
    }
}
