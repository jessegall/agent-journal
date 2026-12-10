<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Records\Dtos\RecordStanding;
use App\Deprecated\Records\Dtos\RecordSummary;
use App\Deprecated\Records\Dtos\SummaryLine;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Enums\Alignment;
use Domain\Chat\Enums\Emphasis;
use Domain\Chat\Support\Cards\Button;
use Domain\Chat\Support\Cards\CountedProgress;
use Domain\Chat\Support\Cards\DestinationArgument;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockDestination;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\Duration;
use Domain\Chat\Support\Cards\Inline;
use Domain\Chat\Support\Cards\StateLabel;
use Domain\Chat\Support\Cards\Subtitle;
use PhpOption\None;
use PhpOption\Option;

/**
 * A record docked as its owner summarizes it: its title, where it stands, how long it ran, its lines, how far it got,
 * and Open when the viewer may open its page.
 *
 * @deprecated
 */
final readonly class SummaryDockable implements Dockable
{
    public function __construct(private RecordSummary $summary, private Icon $icon) {}

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity($this->summary->id);
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $header = new DockHeader($this->summary->title, $this->icon, $this->state(), $this->details());
        $elements = $this->elementsFor($context);

        return DockCard::ofElements($header, ...$elements);
    }

    /**
     * How long the record ran, when it has a period.
     *
     * @return list<DockElement>
     */
    private function details(): array
    {
        $period = $this->summary->period;

        if ($period === null) {
            return [];
        }

        return [new Duration('duration', $period->startedAt, $period->finishedAt)];
    }

    /**
     * Where the record stands, when its owner says.
     */
    private function state(): StateLabel|null
    {
        if ($this->summary->standing === null) {
            return null;
        }

        return self::label('state', $this->summary->standing);
    }

    /**
     * The record's page when it has one the viewer may open.
     *
     * @return Option<DockDestination>
     */
    private function openPage(CardContext $context): Option
    {
        $page = $this->summary->page;

        if ($page === null) {
            return None::create();
        }

        return $context->permittedDestination(
            new DockDestination($page->page, new DestinationArgument($page->argument, $page->value)),
        );
    }

    /**
     * A line alone, or beside where it stands when it is a step.
     */
    private static function line(SummaryLine $line): DockElement
    {
        if ($line->standing === null) {
            return new Subtitle($line->key, $line->text);
        }

        $children = new Subtitle("{$line->key}-text", $line->text);
        $label = self::label("{$line->key}-state", $line->standing);

        return new Inline(
            $line->key,
            Alignment::Between,
            $children,
            $label,
        );
    }

    private static function label(string $key, RecordStanding $standing): StateLabel
    {
        return new StateLabel($key, $standing->word, $standing->tone);
    }

    /**

     * @return list<DockElement>

     */
    private function elementsFor(CardContext $context): array
    {
        $elements = [];

        foreach ($this->summary->lines as $line) {
            $elements[] = self::line($line);
        }

        $progress = $this->summary->progress;

        if ($progress !== null) {
            $elements[] = new CountedProgress('progress', $progress->finished, $progress->total);
        }

        foreach ($this->openPage($context) as $permitted) {
            $elements[] = new Button('open', 'Open', Emphasis::Primary, $permitted);
        }

        return $elements;
    }
}
