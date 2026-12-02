<?php

declare(strict_types=1);

namespace App\Support\Reads\Contracts;

use App\Http\Pages\Data\TextSections;
use App\Http\Pages\Data\TextVersionSummary;
use App\Support\Reads\Data\PageSize;
use App\Support\RecordIdentity;
use App\Support\TextPart;
use App\Support\TextSelection;

/**
 * Reads the text of a record the caller may read, one version at a time and a bounded part at a time: which version,
 * its sections, and a part of its lines. A missing record and one the caller may not read look the same.
 */
interface TextLookup
{
    /**
     * The version named, or the current one for none.
     */
    public function version(RecordIdentity $target, string|null $version = null): TextVersionSummary;

    /**
     * The sections after the given number, zero for the first page.
     */
    public function sections(RecordIdentity $target, string $version, int $afterSection, PageSize $size): TextSections;

    /**
     * A bounded part of the version's lines, with the line to read on from when it was cut.
     */
    public function read(RecordIdentity $target, string $version, TextSelection $selection): TextPart;
}
