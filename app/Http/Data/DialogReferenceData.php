<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\DomainFolder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dialog named by the class it belongs to: the command its form runs, or a PageDialog with the record it is about and
 * the component that draws it.
 */
#[TypeScript]
final class DialogReferenceData extends JournalData
{
    /**
     * The owner of a dialog that belongs to no domain.
     */
    private const string CORE = 'core';

    /**
     * @param  string  $key
     * @param  Option<string>  $recordId
     * @param  Option<PageComponentData>  $component  none for a form
     */
    public function __construct(
        public readonly string $key,
        public readonly Option $recordId = new None(),
        public readonly Option $component = new None(),
    ) {}

    /**
     * The dialog of the class.
     *
     * @param  class-string  $class
     * @return self
     */
    public static function to(string $class): self
    {
        $owner = DomainFolder::find($class)->map(basename(...))->map(Str::kebab(...))->getOrElse(self::CORE);
        $name = Str::kebab(class_basename($class));
        $component = PageComponentData::namedBy($class, DialogComponent::class);

        return new self("{$owner}.{$name}", component: $component);
    }

    /**
     * The dialog of the class about the record with the id.
     *
     * @param  class-string<PageDialog>  $dialog
     * @param  string  $recordId
     * @return self
     */
    public static function forRecord(string $dialog, string $recordId): self
    {
        return clone (self::to($dialog), ['recordId' => Option::fromValue($recordId)]);
    }

    /**
     * The form for one subject, such as the record with the id, where a page has one for each.
     */
    public function for(string $subject): self
    {
        return clone ($this, ['key' => "{$this->key}.{$subject}"]);
    }
}
