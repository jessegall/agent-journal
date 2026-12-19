<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\DomainFolder;
use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dialog of a page, named by the class it belongs to: the command its form runs, or the class that makes the dialog.
 */
#[TypeScript]
final class DialogReferenceData extends JournalData
{
    /**
     * The owner of a dialog that belongs to no domain.
     */
    private const string CORE = 'core';

    public function __construct(public readonly string $key) {}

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

        return new self("{$owner}.{$name}");
    }

    /**
     * The dialog of the class for one subject, such as the record with the id, where a page has one for each.
     */
    public function for(string $subject): self
    {
        return new self("{$this->key}.{$subject}");
    }
}
