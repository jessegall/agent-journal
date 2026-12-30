<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\EditorFieldsData;
use App\Http\Data\EditorTextData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordNameData;

/**
 * Builds a EditorTextData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class EditorTextDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'key',
        'title',
        'shownTitle',
        'titleName',
        'body',
        'textVersion',
        'authorName',
        'authorLine',
    ];

    /**
     * The builder with the key set.
     *
     * @param  string  $key
     * @return self
     */
    public function key(string $key): self
    {
        return $this->with('key', $key);
    }

    /**
     * The builder with the title set.
     *
     * @param  string  $title
     * @return self
     */
    public function title(string $title): self
    {
        return $this->with('title', $title);
    }

    /**
     * The builder with the shown title set.
     *
     * @param  string  $shownTitle
     * @return self
     */
    public function shownTitle(string $shownTitle): self
    {
        return $this->with('shownTitle', $shownTitle);
    }

    /**
     * The builder with the title name set.
     *
     * @param  string  $titleName
     * @return self
     */
    public function titleName(string $titleName): self
    {
        return $this->with('titleName', $titleName);
    }

    /**
     * The builder with the body set.
     *
     * @param  string  $body
     * @return self
     */
    public function body(string $body): self
    {
        return $this->with('body', $body);
    }

    /**
     * The builder with the text version set.
     *
     * @param  int  $textVersion
     * @return self
     */
    public function textVersion(int $textVersion): self
    {
        return $this->with('textVersion', $textVersion);
    }

    /**
     * The builder with the author name set.
     *
     * @param  string  $authorName
     * @return self
     */
    public function authorName(string $authorName): self
    {
        return $this->with('authorName', $authorName);
    }

    /**
     * The builder with the author line set.
     *
     * @param  string  $authorLine
     * @return self
     */
    public function authorLine(string $authorLine): self
    {
        return $this->with('authorLine', $authorLine);
    }

    /**
     * The builder with the author time set.
     *
     * @param  Option<string>|string  $authorTime
     * @return self
     */
    public function authorTime(mixed $authorTime): self
    {
        return $this->with('authorTime', $authorTime);
    }

    /**
     * The builder with the save href set.
     *
     * @param  Option<string>|string  $saveHref
     * @return self
     */
    public function saveHref(mixed $saveHref): self
    {
        return $this->with('saveHref', $saveHref);
    }

    /**
     * The builder with the primary action set.
     *
     * @param  Option<PageActionData>|PageActionData  $primaryAction
     * @return self
     */
    public function primaryAction(mixed $primaryAction): self
    {
        return $this->with('primaryAction', $primaryAction);
    }

    /**
     * The builder with the record names set.
     *
     * @param  array<string, RecordNameData>  $recordNames
     * @return self
     */
    public function recordNames(array $recordNames): self
    {
        return $this->with('recordNames', $recordNames);
    }

    /**
     * The builder with the previous body set.
     *
     * @param  Option<string>|string  $previousBody
     * @return self
     */
    public function previousBody(mixed $previousBody): self
    {
        return $this->with('previousBody', $previousBody);
    }

    /**
     * The builder with the fields set.
     *
     * @param  EditorFieldsData  $fields
     * @return self
     */
    public function fields(EditorFieldsData $fields): self
    {
        return $this->with('fields', $fields);
    }

    /**
     * The EditorTextData of the values set; refused while a required value is missing.
     *
     * @return EditorTextData
     *
     * @throws BuildIncomplete
     */
    public function build(): EditorTextData
    {
        return $this->built(EditorTextData::class, self::REQUIRED);
    }
}
