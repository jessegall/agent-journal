<?php

declare(strict_types=1);

namespace Domain\Books\Commands\ReadBookPage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Books\Data\BookPageReadingData;
use Domain\Books\Data\ReadBookPageData;
use Domain\Books\Enums\BookPageScope;
use Domain\Books\Models\BookPage;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(ReadBookPageCommand::class)]
final readonly class ReadBookPageHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Reads what is requested of the page and links its book to the agent.
     */
    public function handle(BookPage $page, Actor $actor, ReadBookPageData $data): BookPageReadingData
    {
        $revision = $data->revision;
        $text = $revision->map($page->withTextOfRevision(...))->getOrElse($page);
        $number = $revision->getOrElse($page->newestRevisionNumber());

        $this->agents->linkRecord(RecordReference::of($page->book), $actor->actorId());

        return match ($data->scope) {
            BookPageScope::Whole => BookPageReadingData::ofText($text, $number),
            BookPageScope::Revisions => BookPageReadingData::ofRevisions($text, $number),
        };
    }
}
