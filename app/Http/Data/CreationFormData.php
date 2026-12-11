<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Http\Enums\CreationFieldType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The dialog of a new record: the name an action opens it by, its title, its fields, its submit and cancel labels and the address
 * it posts to.
 */
#[TypeScript]
final class CreationFormData extends Data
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
     * A dialog that asks nothing and confirms an action, such as deleting a record.
     */
    public static function confirm(string $dialog, string $title, string $submit, string $url): self
    {
        return self::of($dialog, $title, [], $submit, $url);
    }

    /**
     * A dialog that gives a record another name, its one field filled with the name it has.
     */
    public static function rename(string $dialog, string $name, string $field, string $url): self
    {
        $fields = [new CreationFieldData($field, self::NAME_LABEL, CreationFieldType::Text, $name, $name)];

        return self::of($dialog, "Rename {$name}", $fields, self::SAVE, $url);
    }
}
