<?php

declare(strict_types=1);

namespace App\Records\Repositories;

use App\Records\Contracts\RecordRepository;
use App\Records\Data\TextSections;
use App\Records\Data\TextVersionSummary;
use App\Records\Exceptions\TargetHasNoText;
use App\Records\Exceptions\TextSelectionRefused;
use App\Records\Reads\Contracts\TextContent;
use App\Records\Reads\Contracts\TextRepository as TextResolverContract;
use App\Support\Data\RecordIdentity;
use App\Support\Data\TextExcerpt;
use App\Support\Data\TextSelection;
use App\Support\MarkdownText;
use App\Support\Reads\Dtos\PageSize;
use App\Support\Text\Dtos\TextVersion;

/**
 * Reads a record's text through the record: it is authorized first, then only the version asked for is loaded.
 */
final readonly class TextRepository implements TextResolverContract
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

    public function sections(RecordIdentity $target, string $version, int $afterSection, PageSize $size): TextSections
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

        return TextSections::from(
            [
                'items' => $page,
                'nextAfterSection' => count($after) > $size->records ? $page[$size->records - 1]->number : null,
            ],
        );
    }

    public function read(RecordIdentity $target, string $version, TextSelection $selection): TextExcerpt
    {
        if ($selection->isWholeText) {
            throw TextSelectionRefused::unbounded();
        }

        if ($selection->isFiltered()) {
            throw TextSelectionRefused::filtered();
        }

        return MarkdownText::body($this->textVersion($target, $version)->text)->excerpt($selection);
    }

    private function textVersion(RecordIdentity $target, string|null $version): TextVersion
    {
        $record = $this->records->requireReadable($target);

        if ($record instanceof TextContent) {
            return $record->textVersion($version);
        }

        throw TargetHasNoText::for($target->type);
    }
}
