<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Bus\Command;
use App\Engine\Data\JournalData;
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
    private const string CANCEL = 'Cancel';

    /**
     * The label of a rename dialog's field.
     */
    private const string NAME_LABEL = 'Name';

    /**
     * The submit button of a rename dialog.
     */
    private const string SAVE = 'Save';

    /**
     * @param  list<CreationFieldData>  $fields
     */
    public function __construct(
        public readonly string $dialog,
        public readonly string $title,
        #[DataCollectionOf(CreationFieldData::class)]
        public readonly array $fields,
        public readonly string $submit,
        public readonly string $cancel,
        public readonly string $url,
    ) {}

    /**
     * A page's creation dialog, closed by the cancel button every dialog shares.
     *
     * @param  list<CreationFieldData>  $fields
     * @return self
     */
    public static function of(string $dialog, string $title, array $fields, string $submit, string $url): self
    {
        return self::from([
            'dialog' => $dialog,
            'title' => $title,
            'fields' => $fields,
            'submit' => $submit,
            'cancel' => self::CANCEL,
            'url' => $url,
        ]);
    }

    /**
     * A dialog that gives a record another name, its one field filled with the name it has.
     */
    public static function rename(string $dialog, string $name, string $field, string $url): self
    {
        return self::of($dialog, "Rename {$name}", [CreationFieldData::text($field, self::NAME_LABEL, $name, $name)], self::SAVE, $url);
    }

    /**
     * A dialog that gives a record another name through the reader action of the command.
     *
     * @param  class-string<Command>  $command
     * @return self
     */
    public static function renameThrough(
        string $dialog,
        string $name,
        string $field,
        string $command,
        string $recordId,
    ): self {
        $url = ReaderActionAddress::of($command, $recordId);

        return self::rename($dialog, $name, $field, $url);
    }
}
