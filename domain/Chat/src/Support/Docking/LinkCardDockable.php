<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Records\Pages\Data\RecordCard;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockDestination;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\Stack;
use Domain\Chat\Support\Cards\Subtitle;

/**
 * A record whose owner composes no card of its own, docked as its link card shows it: its title, its abstract when it
 * has one, and Open only when its page is a declared page the viewer may open.
 *
 * @deprecated
 */
final readonly class LinkCardDockable implements Dockable
{
    public function __construct(private RecordCard $record, private DockDestination|null $page = null) {}

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity($this->record->id);
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $header = new DockHeader($this->record->title, Icon::File);

        $open = $this->open($context);

        return DockCard::named($header, $this->root(), $open);
    }

    private function open(CardContext $context): DockDestination|null
    {
        if ($this->page === null) {
            return null;
        }

        return $context->permittedDestination($this->page)->getOrElse(null);
    }

    private function root(): Stack
    {
        if ($this->record->abstract === null) {
            return Stack::root();
        }

        return Stack::root(new Subtitle('abstract', $this->record->abstract));
    }
}
