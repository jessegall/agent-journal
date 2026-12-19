<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;

/**
 * The forms that create a skill and change one.
 */
final class SkillFormFactory
{
    /**
     * The form that creates a skill.
     */
    public static function create(string $address): CreationFormData
    {
        $fields = self::fieldsOf();

        return CreationFormData::of(DialogReferenceData::to(CreateSkillCommand::class), __('skills.creation_forms.title'), $fields, __('skills.creation_forms.submit'), $address);
    }

    /**
     * The form that changes a skill, filled with what it holds.
     */
    public static function edit(string $address, string $name, string $description, string $body): CreationFormData
    {
        $fields = self::fieldsOf(new Some($name), new Some($description), new Some($body));

        return CreationFormData::of(DialogReferenceData::to(UpdateSkillCommand::class), __('skills.form.edit_title'), $fields, __('skills.form.edit_submit'), $address);
    }

    /**
     * The name, the description and the Markdown of a skill, filled with the values given; empty for a new skill.
     *
     * @param  Option<string>  $name
     * @param  Option<string>  $description
     * @param  Option<string>  $body
     * @return list<CreationFieldData>
     */
    private static function fieldsOf(
        Option $name = new None(),
        Option $description = new None(),
        Option $body = new None(),
    ): array {
        return [
            CreationFieldData::text('name', __('skills.creation_forms.label.name'), __('skills.creation_forms.placeholder.what_the_skill'), $name),
            CreationFieldData::text('description', __('skills.creation_forms.label.description'), __('skills.creation_forms.placeholder.when_an_agent'), $description),
            CreationFieldData::markdown('body', __('skills.creation_forms.label.skill'), __('skills.creation_forms.placeholder.what_the_agent'), $body),
        ];
    }
}
