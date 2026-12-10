<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Pages\ListPage\Data\CreationFieldData;

/**
 * The fields, labels and destination of a page action that submits a form.
 *
 * @deprecated
 */
#[TypeScript]
final class FormData extends Data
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
        public readonly bool|Optional $usesProject = new Optional(),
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

    public static function forAction(string $name, string $label, string $url): self
    {
        return self::from([
            'name' => $name,
            'title' => $label,
            'url' => $url,
            'fields' => [],
            'sendLabel' => $label,
            'confirmation' => '',
        ]);
    }

    /**
     * The same form, which an agent may also draft into when a noun is given, offered as its guided way.
     */
    public function draftedAs(string|null $noun, string $guidedWay): self
    {
        return clone ($this, ['draftNoun' => $noun, 'guidedWay' => $guidedWay]);
    }

    /**
     * The same form, whose record may belong to no project.
     */
    public function allowingGlobal(): self
    {
        return clone ($this, ['allowsGlobal' => true]);
    }

    public function outsideProjects(): self
    {
        return clone ($this, ['usesProject' => false]);
    }
}
