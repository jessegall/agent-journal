<?php

declare(strict_types=1);

namespace Domain\Instructions\Support;

use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Http\Controllers\UploadUserInstructionsController;
use Illuminate\Container\Container;

/**
 * The forms that write a piece of instructions: its name and its Markdown, which offers the placeholders after {{.
 */
final class InstructionFormFactory
{
    /**
     * The form that creates a piece.
     */
    public static function create(string $address): CreationFormData
    {
        return CreationFormData::of(DialogReferenceData::to(CreateUserInstructionCommand::class), __('instructions.form.create_title'), self::fieldsOf(), __('instructions.form.create_submit'), $address);
    }

    /**
     * The form that changes a piece, filled with what it holds.
     */
    public static function edit(string $address, string $name, string $body): CreationFormData
    {
        $fields = self::fieldsOf(new Some($name), new Some($body));

        return CreationFormData::of(DialogReferenceData::to(UpdateUserInstructionCommand::class), __('instructions.form.edit_title'), $fields, __('instructions.form.edit_submit'), $address);
    }

    /**
     * The dialog that uploads Markdown files.
     */
    public static function uploadDialog(): DialogReferenceData
    {
        return DialogReferenceData::to(UploadUserInstructionsController::class);
    }

    /**
     * The form that uploads Markdown files, each to become a piece.
     */
    public static function upload(string $address): CreationFormData
    {
        $field = CreationFieldData::files('files', __('instructions.upload.label'), '.md', new Some(__('instructions.upload.hint')));

        return CreationFormData::of(self::uploadDialog(), __('instructions.upload.title'), [$field], __('instructions.upload.submit'), $address);
    }

    /**
     * The name and the Markdown of a piece, filled with the values given; empty for a new piece.
     *
     * @param  Option<string>  $name
     * @param  Option<string>  $body
     * @return list<CreationFieldData>
     */
    private static function fieldsOf(Option $name = new None(), Option $body = new None()): array
    {
        return [
            CreationFieldData::text('name', __('instructions.form.name_label'), __('instructions.form.name_placeholder'), $name),
            CreationFieldData::markdown('body', __('instructions.form.body_label'), __('instructions.form.body_placeholder'), $body, placeholders: self::placeholders()),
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
            $options[] = CreationOptionData::from([
                'value' => $key,
                'label' => $description,
            ]);
        }

        return $options;
    }
}
