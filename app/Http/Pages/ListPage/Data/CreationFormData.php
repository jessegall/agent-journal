<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dialog a list page opens to make a new record, named so an action opens it: its title, its fields, where it sends
 * them, what its send button and its confirmation say, the noun an agent drafts when one can, and whether the record may
 * belong to no project.
 */
#[TypeScript]
final class CreationFormData extends Data
{
    /**
     * @param  list<CreationFieldData>  $fields
     */
    public function __construct(
        public readonly string $name,
        public readonly string $title,
        public readonly string $url,
        #[DataCollectionOf(CreationFieldData::class)]
        public readonly array $fields,
        public readonly string $sendLabel,
        public readonly string $confirmation,
        public readonly string|null $draftNoun = null,
        public readonly string $guidedWay = 'Write it with an agent',
        public readonly bool $allowsGlobal = false,
    ) {}

    /**
     * A form for a new record, filled in by hand.
     *
     * @param  list<CreationFieldData>  $fields
     */
    public static function forRecord(
        string $name,
        string $title,
        string $url,
        array $fields,
        string $sendLabel,
        string $confirmation,
    ): self {
        return new self($name, $title, $url, $fields, $sendLabel, $confirmation);
    }

    /**
     * The same form, which an agent may also draft into when a noun is given, offered as its guided way.
     */
    public function draftedAs(string|null $draftNoun, string $guidedWay): self
    {
        return clone ($this, ['draftNoun' => $draftNoun, 'guidedWay' => $guidedWay]);
    }

    /**
     * The same form, whose record may belong to no project.
     */
    public function allowingGlobal(): self
    {
        return clone ($this, ['allowsGlobal' => true]);
    }
}
