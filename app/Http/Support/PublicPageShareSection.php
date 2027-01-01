<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\Shareable;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Records\RecordReference;
use App\Engine\Records\SharedPage;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\PublicLinks;
use App\Enums\Icon;
use App\Http\Data\ShareSectionData;
use App\Http\Data\SharedLinkStateData;
use App\Http\Data\SharedPageSectionData;
use App\Http\Dialogs\Contracts\ShareAddressSource;
use App\Http\Dialogs\Contracts\ShareSectionSource;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\Carbon;
use Override;

/**
 * The part of the share dialog about the public link of a record that has a page of its own.
 */
final readonly class PublicPageShareSection implements ShareSectionSource
{
    public function __construct(
        private PublicShareRecordReader $records,
        private Journal $journal,
        private UrlGenerator $urls,
        private PublicLinks $links,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sectionFor(RecordReference $record): Option
    {
        foreach ($this->records->find($record) as $shared) {
            if (! $this->isOffered($shared)) {
                return new None();
            }

            foreach ($this->journal->extensions()->implementing(ShareAddressSource::class)->make() as $source) {
                return new Some($this->sectionOf($record, $shared, $source));
            }
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pageOf(RecordReference $record, int $version): Option
    {
        return new None();
    }

    /**
     * Whether the record has a page now, or will once it is published.
     */
    private function isOffered(Shareable $record): bool
    {
        return $record->awaitsPublishing() || $record->sharedPage()->isDefined();
    }

    /**
     * The choice of the public link with what its component needs.
     */
    private function sectionOf(RecordReference $record, Shareable $shared, ShareAddressSource $source): ShareSectionData
    {
        $link = SharedLink::query()->forRecords($record->type, [$record->id])->option();

        $content = new SharedPageSectionData(
            $record->type,
            $record->id,
            $shared->awaitsPublishing(),
            ! $this->links->areOn(),
            $this->urls->route('records.share.preview'),
            $source->standing()->map($this->noteOf(...)),
            $source->read(),
            $link->map(static fn (SharedLink $made): int => $made->generation)->getOrElse(0),
            $link->flatMap($this->stateOf(?, $shared)),
            $this->urls->route('records.share.issue'),
            $this->urls->route('records.share.show'),
            $this->urls->route('records.share.update'),
            $this->urls->route('records.share.end'),
        );

        return new ShareSectionData(
            PageComponentData::ofPage(self::class, 'components/share/PublicPageSection'),
            $content,
            __('core.share.page.label'),
            __('core.share.page.line'),
            Icon::Link,
        );
    }

    /**
     * Where an open link stands; none once it ended or its time is over.
     *
     * @param  SharedLink  $link
     * @param  Shareable  $shared
     * @return Option<SharedLinkStateData>
     */
    private function stateOf(SharedLink $link, Shareable $shared): Option
    {
        if ($link->expires_at !== null && $link->expires_at->isPast()) {
            return new None();
        }

        $current = $shared->sharedPage()->map(static fn (SharedPage $page): string => $page->fingerprint());

        return $link->copy_id->flatMap(SharedCopy::findById(...))
            ->map(static fn (SharedCopy $copy): SharedLinkStateData => new SharedLinkStateData(
                $copy->origin,
                Option::fromValue($link->expires_at)
                    ->map(static fn (Carbon $end): string => $end->utc()->toIso8601String()),
                $link->password_digest->isDefined(),
                $link->key_reference->isDefined(),
                ! $current->isSameAs(new Some($copy->source_fingerprint)),
            ));
    }

    /**
     * What to know about the address a link would use.
     */
    private function noteOf(LinkAddress $address): string
    {
        if ($address->door->is(LinkDoor::Tunnel)) {
            return __('core.share.preview.provider');
        }

        return __('core.share.preview.own_address');
    }
}
