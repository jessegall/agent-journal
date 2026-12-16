<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;

/**
 * The forms that create a skill and change one.
 */
final class SkillFormFactory
{
    /**
     * The create dialog.
     */
    public const string CREATE_DIALOG = 'skills.create';

    /**
     * The edit dialog.
     */
    public const string EDIT_DIALOG = 'skills.edit';

    /**
     * The form that creates a skill.
     */
    public static function create(string $address): CreationFormData
    {
        $fields = self::fieldsOf('', '', '');

        return CreationFormData::of(self::CREATE_DIALOG, __('skills.creation_forms.title'), $fields, __('skills.creation_forms.submit'), $address);
    }

    /**
     * The form that changes a skill, filled with what it holds.
     */
    public static function edit(string $address, string $name, string $description, string $body): CreationFormData
    {
        $fields = self::fieldsOf($name, $description, $body);

        return CreationFormData::of(self::EDIT_DIALOG, __('skills.form.edit_title'), $fields, __('skills.form.edit_submit'), $address);
    }

    /**
     * The name, the description and the Markdown of a skill.
     *
     * @param  string  $name
     * @param  string  $description
     * @param  string  $body
     * @return list<CreationFieldData>
     */
    private static function fieldsOf(string $name, string $description, string $body): array
    {
        return [
            CreationFieldData::text('name', __('skills.creation_forms.label.name'), __('skills.creation_forms.placeholder.what_the_skill'), $name),
            CreationFieldData::text('description', __('skills.creation_forms.label.description'), __('skills.creation_forms.placeholder.when_an_agent'), $description),
            CreationFieldData::markdown('body', __('skills.creation_forms.label.skill'), __('skills.creation_forms.placeholder.what_the_agent'), $body),
        ];
    }
}
