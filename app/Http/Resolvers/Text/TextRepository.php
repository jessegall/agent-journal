<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Text;

use App\Records\Contracts\RecordRepository;
use App\Records\Data\TextSectionPage;
use App\Records\Data\TextVersionSummary;
use App\Records\Exceptions\TargetHasNoText;
use App\Records\Exceptions\TextSelectionRefused;
use App\Records\Reads\Contracts\TextContent;
use App\Support\Data\RecordIdentity;
use App\Support\Data\TextExcerpt;
use App\Support\Data\TextSelection;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\MarkdownText;
use App\Support\Reads\Dtos\PageSize;
use App\Support\Text\Dtos\TextVersion;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads a record's text through the record: it is authorized first, then only the version asked for is loaded.
 */
final readonly class TextRepository
{
    public function __construct(private RecordRepository $records) {}

    public function version(RecordIdentity $target, string|null $version = null): TextVersionSummary
    {
        $text = $this->textVersion($target, $version);

        return TextVersionSummary::from([
            'version' => $text->version,
            'label' => $text->label,
            'lineCount' => $text->lineCount(),
        ]);
    }

    public function sections(RecordIdentity $target, string $version, int $afterSection, PageSize $size): TextSectionPage
    {
        $versionSections = $this->textVersion($target, $version)->sections;

        $sections = array_filter(
            $versionSections,
            fn ($section) => $section->number > $afterSection,
        );

        $after = array_values(
            $sections,
        );

        $page = array_slice($after, 0, $size->records);

        return TextSectionPage::from(
            [
                'items' => $page,
                'nextAfterSection' => count($after) > $size->records ? $page[$size->records - 1]->number : null,
            ],
        );
    }

    public function read(RecordIdentity $target, string $version, TextSelection $selection): TextExcerpt
    {
        if ($this->readsWholeText($selection)) {
            throw TextSelectionRefused::unbounded();
        }

        if ($selection->isFiltered()) {
            throw TextSelectionRefused::filtered();
        }

        return MarkdownText::body($this->textVersion($target, $version)->text)->excerpt($selection);
    }

    private function textVersion(RecordIdentity $target, string|null $version = null): TextVersion
    {
        $record = $this->records->requireReadable($target);

        if ($this->isTextContent($record)) {
            return $record->textVersion($version);
        }

        throw TargetHasNoText::for($target->type);
    }

    /** @phpstan-assert-if-true TextContent $record */
    private function isTextContent(
        Model&LockingModel $record,
    ): bool {
        return $record instanceof TextContent;
    }

    private function readsWholeText(\App\Support\Data\TextSelection $selection): bool
    {
        return (bool) ($selection->isWholeText);
    }
}
