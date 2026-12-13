<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Resolvers;

use App\Engine\Actors\ActorNameReader;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Inboxes\Http\Requests\InboxRequest;
use Override;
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
            $text = Option::fromArraysValue($names, $memberId)->getOrElse($memberId);

            $lines[] = ReaderLineData::from(['text' => $text, 'note' => Optional::create()]);
        }

        return ReaderSectionData::from(['title' => self::TITLE, 'lines' => $lines]);
    }
}
