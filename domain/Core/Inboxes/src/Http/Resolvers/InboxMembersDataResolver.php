<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Inboxes\Http\Requests\InboxRequest;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The members of the inbox the address names, each by name, or as a former member when nobody has the id any more.
 *
 * @implements PageResolver<ReaderSectionData>
 */
final readonly class InboxMembersDataResolver implements PageResolver
{
    public function __construct(
        private InboxRequest $request,
        private ActorNameReader $names,
    ) {}

    /**
     * The inbox's members as a section of lines.
     */
    #[Override]
    public function resolve(): ReaderSectionData
    {
        $inbox = $this->request->record();
        $memberIds = $inbox->memberActorIds();
        $names = $this->names->namesOf($memberIds);
        $lines = [];

        foreach ($memberIds as $memberId) {
            $text = Option::fromArraysValue($names, $memberId)->getOrElse(__('inboxes.inbox_members.former_member'));

            $lines[] = ReaderLineData::from([
                'text' => $text,
                'note' => Optional::create(),
            ]);
        }

        return ReaderSectionData::from([
            'title' => __('inboxes.inbox_members.title'),
            'lines' => $lines,
        ]);
    }
}
