<?php

declare(strict_types=1);

namespace Domain\Instructions\Support;

use App\Engine\Instructions\InstructionComposer;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use Illuminate\Container\Container;

/**
 * The forms that write a piece of instructions: its name and its Markdown, which offers the placeholders after {{.
 */
final class InstructionFormFactory
{
    /**
     * The create dialog.
     */
    public const string CREATE_DIALOG = 'instructions.create';

    /**
     * The edit dialog.
     */
    public const string EDIT_DIALOG = 'instructions.edit';

    /**
     * The upload dialog.
     */
    public const string UPLOAD_DIALOG = 'instructions.upload';

    /**
     * The form that creates a piece.
     */
    public static function create(string $address): CreationFormData
    {
        return CreationFormData::of(self::CREATE_DIALOG, __('instructions.form.create_title'), self::fieldsOf('', ''), __('instructions.form.create_submit'), $address);
    }

    /**
     * The form that changes a piece, filled with what it holds.
     */
    public static function edit(string $address, string $name, string $body): CreationFormData
    {
        return CreationFormData::of(self::EDIT_DIALOG, __('instructions.form.edit_title'), self::fieldsOf($name, $body), __('instructions.form.edit_submit'), $address);
    }

    /**
     * The form that uploads Markdown files, each to become a piece.
     */
    public static function upload(string $address): CreationFormData
    {
        $field = CreationFieldData::files('files', __('instructions.upload.label'), '.md', __('instructions.upload.hint'));

        return CreationFormData::of(self::UPLOAD_DIALOG, __('instructions.upload.title'), [$field], __('instructions.upload.submit'), $address);
    }

    /**
     * The name and the Markdown of a piece.
     *
     * @param  string  $name
     * @param  string  $body
     * @return list<CreationFieldData>
     */
    private static function fieldsOf(string $name, string $body): array
    {
        return [
            CreationFieldData::text('name', __('instructions.form.name_label'), __('instructions.form.name_placeholder'), $name),
            CreationFieldData::markdown('body', __('instructions.form.body_label'), __('instructions.form.body_placeholder'), $body, self::placeholders()),
        ];
    }

    /**
     * Each placeholder a piece may hold, with what it stands for.
     *
     * @return list<CreationOptionData>
     */
    private static function placeholders(): array
    {
        $options = [];
        $descriptions = Container::getInstance()->make(InstructionComposer::class)->placeholderDescriptions();

        foreach ($descriptions as $key => $description) {
            $options[] = CreationOptionData::from(['value' => $key, 'label' => $description]);
        }

        return $options;
    }
}
