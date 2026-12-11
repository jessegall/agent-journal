<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Resolvers;

use App\Engine\Actors\ActorNames;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Inboxes\Http\Requests\InboxRequest;
use Domain\Inboxes\InboxesStore;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * The members of the inbox the address names, each by name, or by actor id when no source has the name.
 *
 * @implements PageResolver<ReaderSectionData>
 */
final readonly class InboxMembersDataResolver implements PageResolver
{
    /**
     * The title of the members section.
     */
    private const string TITLE = 'Members';

    public function __construct(
        private InboxRequest $request,
        private InboxesStore $inboxes,
        private ActorNames $names,
    ) {}

    /**
     * The inbox's members as a section of lines.
     */
    public function resolve(): ReaderSectionData
    {
        $memberIds = $this->inboxes->memberIdsOf($this->request->recordId());
        $names = $this->names->namesOf($memberIds);
        $lines = [];

        foreach ($memberIds as $memberId) {
            $name = Option::fromArraysValue($names, $memberId)->getOrElse($memberId);
            $lines[] = new ReaderLineData($name, Optional::create());
        }

        return ReaderSectionData::from(['title' => self::TITLE, 'lines' => $lines]);
    }
}
