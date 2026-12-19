<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Bus\Command;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The dialog of a new record: the name an action opens it by, its title, its fields, its submit and cancel labels and the address
 * it posts to.
 */
#[TypeScript]
final class CreationFormData extends JournalData
{
    /**
     * @param  DialogReferenceData  $dialog
     * @param  string  $title
     * @param  list<CreationFieldData>  $fields
     * @param  string  $submit
     * @param  string  $cancel
     * @param  string  $url
     * @param  Option<string>  $draftUrl  where an agent drafts the form from a sentence; null when nobody does
     * @param  Option<DraftingOffData>  $draftingOff  why no agent can draft it now; null while one can
     */
    public function __construct(
        public readonly DialogReferenceData $dialog,
        public readonly string $title,
        #[DataCollectionOf(CreationFieldData::class)]
        public readonly array $fields,
        public readonly string $submit,
        public readonly string $cancel,
        public readonly string $url,
        public readonly Option $draftUrl,
        public readonly Option $draftingOff,
    ) {}

    /**
     * The form that says where an agent drafts it; null for a form nobody drafts.
     *
     * @param  Option<string>  $address
     * @param  Option<DraftingOffData>  $draftingOff
     * @return self
     */
    public function draftedAt(Option $address = new None(), Option $draftingOff = new None()): self
    {
        return clone ($this, [
            'draftUrl' => $address,
            'draftingOff' => $draftingOff,
        ]);
    }

    /**
     * A page's creation dialog, closed by the cancel button every dialog shares.
     *
     * @param  DialogReferenceData  $dialog
     * @param  string  $title
     * @param  list<CreationFieldData>  $fields
     * @param  string  $submit
     * @param  string  $url
     * @return self
     */
    public static function of(
        DialogReferenceData $dialog,
        string $title,
        array $fields,
        string $submit,
        string $url,
    ): self {
        return self::from([
            'dialog' => $dialog,
            'title' => $title,
            'fields' => $fields,
            'submit' => $submit,
            'cancel' => __('core.creation_form.cancel'),
            'url' => $url,
        ]);
    }

    /**
     * The form whose fields fill the command, sent to the address that runs it for a new record.
     *
     * @param  class-string<Command>  $command
     * @param  string  $title
     * @param  list<CreationFieldData>  $fields
     * @param  string  $submit
     * @return self
     */
    public static function forCommand(
        string $command,
        string $title,
        array $fields,
        string $submit,
    ): self {
        $url = ReaderActionAddress::withoutRecord($command);

        return self::of(DialogReferenceData::to($command), $title, $fields, $submit, $url);
    }

    /**
     * A dialog that gives a record another name, its one field filled with the name it has.
     */
    public static function rename(DialogReferenceData $dialog, string $name, string $field, string $url): self
    {
        $title = __('core.creation_form.rename.title', ['name' => $name]);
        $nameLabel = __('core.creation_form.name_label');
        $submit = __('core.creation_form.save');
        $fields = [CreationFieldData::text($field, $nameLabel, $name, Option::fromValue($name))];

        return self::of($dialog, $title, $fields, $submit, $url);
    }

    /**
     * A dialog that gives a record another name through the reader action of the command.
     *
     * @param  string  $name
     * @param  string  $field
     * @param  class-string<Command>  $command
     * @param  string  $recordId
     * @return self
     */
    public static function renameThrough(
        string $name,
        string $field,
        string $command,
        string $recordId,
    ): self {
        $url = ReaderActionAddress::of($command, $recordId);

        return self::rename(DialogReferenceData::to($command), $name, $field, $url);
    }
}
