<?php

declare(strict_types=1);

namespace App\Http\Pages\Runtimes;

use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Http\Pages\Runtimes\Index as RuntimeStatusPageData;
use App\Http\Pages\Runtimes\Partials\RuntimeCard;
use App\Http\Pages\Runtimes\Partials\RuntimeRefusal;
use App\Processes\Data\RecoveryRefusalPartData;
use App\Processes\Data\RuntimeEntryData;
use App\Processes\Data\RuntimeStatus;
use App\Sessions\Contracts\RuntimeResolver;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;

/**
 * The runtime status as summary cards: each runtime's driver, activity, hold, freshness, watchers and a terminal
 * runtime's live link, and under them the owner's recovery controls, settings and latest requests. A refused recovery
 * shows above the runtimes; with none running the page says so.
 */
final readonly class IndexBuilder extends Page implements ContextPageBuilder
{
    private const int RUNTIMES = 50;

    private const int REQUESTS_EACH = 20;

    public function __construct(private RuntimeResolver $runtimes) {}

    public function build(SurfaceContext $context): RuntimeStatusPageData
    {
        return RuntimeStatusPageData::build()->shown($this->content())->finish();
    }

    private function content(): LayoutTree
    {
        $runtimeEntries = array_map(fn (RuntimeStatus $status) => RuntimeEntryData::from([
            'status' => $status,
            'requests' => $this->runtimes->requestsOf($status->sessionId, self::REQUESTS_EACH),
        ]), $this->runtimes->page(1, self::RUNTIMES));

        $parts = [
            LayoutBox::build()
                ->key('header')
                ->style(BoxStyle::Header)
                ->children(
                    LayoutText::build()->key('title')->text('Runtimes')->style(TextStyle::Heading)->finish(),
                )
                ->finish(),
            RuntimeRefusal::from([
                'key' => 'refusal',
                'props' => RecoveryRefusalPartData::from(['errorKey' => 'review']),
            ]),
        ];

        if ($runtimeEntries === []) {
            $parts[] = LayoutNotice::build()
                ->key('empty')
                ->style(NoticeStyle::Empty)
                ->title('No active runtimes.')
                ->finish();
        }

        foreach ($runtimeEntries as $entry) {
            $parts[] = $this->cardOf($entry);
        }

        return LayoutTree::build()
            ->root(
                LayoutBox::build()->key('runtimes')->style(BoxStyle::Stack)->children(...$parts)->finish(),
            )
            ->finish();
    }

    private function cardOf(RuntimeEntryData $entry): Component
    {
        $status = $entry->status;

        $age = $status->observationAgeSeconds === null
            ? 'never observed'
            : "observed {$status->observationAgeSeconds}s ago";

        $summary = [
            LayoutText::build()->key('driver')->text($status->driver)->style(TextStyle::Code)->finish(),
            LayoutText::build()->key('activity')->text($status->activity->value)->finish(),
            LayoutText::build()
                ->key('hold')
                ->text("hold: {$status->hold->value}")
                ->style(TextStyle::Muted)
                ->finish(),
            $status->isStale ? LayoutText::build()
                ->asBadge()
                ->key('observed')
                ->text("{$age}, stale")
                ->tone(BadgeTone::Warn)
                ->finish() : LayoutText::build()
                ->key('observed')
                ->text($age)
                ->style(TextStyle::Muted)
                ->finish(),
        ];

        if ($status->hasScreen) {
            $terminal = LayoutActionData::build()
                ->href(route('web.terminal', ['agent' => $status->agentId], false))
                ->finish();

            $summary[] = LayoutAction::build()
                ->key('terminal')
                ->label('Watch terminal')
                ->action($terminal)
                ->style(ActionStyle::Ghost)
                ->finish();
        }

        if ($status->watchers > 0) {
            $summary[] = LayoutText::build()
                ->key('watchers')
                ->text("{$status->watchers} watching")
                ->style(TextStyle::Muted)
                ->finish();
        }

        return LayoutBox::build()
            ->key($status->runtimeId)
            ->style(BoxStyle::Card)
            ->children(
                LayoutBox::build()->key('summary')->style(BoxStyle::Row)->children(...$summary)->finish(),
                RuntimeCard::from(['key' => 'live', 'props' => $entry]),
            )
            ->finish();
    }
}
