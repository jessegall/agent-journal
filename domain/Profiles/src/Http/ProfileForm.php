<?php

declare(strict_types=1);

namespace Domain\Profiles\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use App\Mcp\Contracts\ToolIndex;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Support\ProfileGrantRegistry;
use Domain\Profiles\Support\ProfileStartFieldFactory;
use Illuminate\Support\Str;

/**
 * The form of a profile, empty for a new one or filled with the profile as it is.
 */
final readonly class ProfileForm
{
    public function __construct(
        private InstructionComposer $composer,
        private ToolIndex $tools,
        private ProfileGrantRegistry $grants,
    ) {}

    /**
     * The form of a new profile.
     */
    public function forNew(): CreationFormData
    {
        $start = ProfileStartFieldFactory::ofNew();
        $access = ProfileAccessData::from([]);

        return CreationFormData::of(
            DialogReferenceData::to(CreateProfileCommand::class),
            __('profiles.form.for_new.title'),
            $this->fieldsOf($start, $access, []),
            __('profiles.form.for_new.submit'),
            route('profiles.store'),
        );
    }

    /**
     * The form that changes the profile, with the switches of the pieces the viewer gets.
     */
    public function forEdit(Profile $profile, Actor $viewer): CreationFormData
    {
        $title = __('profiles.form.for_edit.title', ['number' => $profile->number]);
        $url = route('profiles.update', $profile->id);

        $start = ProfileStartFieldFactory::ofProfile($profile->asResource());

        $fields = $this->fieldsOf(
            $start,
            $profile->access,
            $profile->requirements->items(),
            new Some($profile->name),
            new Some($profile->brief),
        );

        $switches = self::switchesField($this->composer->switchableLabels($viewer), $profile->excluded_instructions);

        return CreationFormData::of(DialogReferenceData::to(UpdateProfileCommand::class), $title, [
            ...$fields,
            $switches,
        ], __('profiles.form.for_edit.submit'), $url);
    }

    /**
     * Every field of the form with the values it shows first: what an agent starts with, what it may use and what must
     * pass before it stops.
     *
     * @param  ProfileStartFieldFactory  $start
     * @param  ProfileAccessData  $access
     * @param  list<ProfileRequirementData>  $requirements
     * @param  Option<string>  $name  none for a new profile
     * @param  Option<string>  $brief  none for a new profile
     * @return list<CreationFieldData>
     */
    private function fieldsOf(
        ProfileStartFieldFactory $start,
        ProfileAccessData $access,
        array $requirements,
        Option $name = new None(),
        Option $brief = new None(),
    ): array {
        return [
            ...$this->startFields($start, $name, $brief),
            ...$this->accessFields($access),
            self::requirementsField($requirements),
        ];
    }

    /**
     * The commands that must pass before an agent stops.
     *
     * @param  list<ProfileRequirementData>  $requirements
     * @return CreationFieldData
     */
    private static function requirementsField(array $requirements): CreationFieldData
    {
        $columns = [
            CreationFieldData::text(
                'name',
                __('profiles.form.requirements_field.label.name'),
                __('profiles.form.requirements_field.placeholder.tests'),
            ),
            CreationFieldData::text(
                'command',
                __('profiles.form.requirements_field.label.command'),
                __('profiles.form.requirements_field.placeholder.composer_test'),
            ),
        ];

        $entries = array_map(
            static fn (ProfileRequirementData $requirement): array => $requirement->toArray(),
            $requirements,
        );

        return CreationFieldData::entries(
            'requirements',
            __('profiles.form.requirements_field.label.checks_before_it'),
            __('profiles.form.no_requirements'),
            $columns,
            $entries,
            __('profiles.form.requirements_field.add_label'),
            new Some(__('profiles.form.requirements_hint')),
        );
    }

    /**
     * What an agent of the profile starts with.
     *
     * @param  ProfileStartFieldFactory  $start
     * @param  Option<string>  $name
     * @param  Option<string>  $brief
     * @return list<CreationFieldData>
     */
    private function startFields(
        ProfileStartFieldFactory $start,
        Option $name = new None(),
        Option $brief = new None(),
    ): array {
        $placeholders = self::optionsOf($this->composer->placeholderDescriptions());

        return [
            CreationFieldData::text(
                'name',
                __('profiles.form.start_fields.label.name'),
                __('profiles.form.start_fields.placeholder.reviewer'),
                $name,
            ),
            ...$start->fields(),
            CreationFieldData::markdown(
                'brief',
                __('profiles.form.start_fields.label.brief'),
                __('profiles.form.start_fields.placeholder.how_an_agent'),
                $brief,
                placeholders: $placeholders,
            ),
        ];
    }

    /**
     * One switch per piece of the journal's text the profile's agents may do without.
     *
     * @param  array<string, string>  $labels  the label of each piece by its key
     * @param  list<string>  $excluded
     * @return CreationFieldData
     */
    private static function switchesField(array $labels, array $excluded): CreationFieldData
    {
        return CreationFieldData::choices(
            'excludedInstructions',
            __('profiles.form.switches.label'),
            __('profiles.form.switches.placeholder'),
            self::optionsOf($labels),
            $excluded,
        );
    }

    /**
     * What an agent of the profile may use.
     *
     * @param  ProfileAccessData  $access
     * @return list<CreationFieldData>
     */
    private function accessFields(ProfileAccessData $access): array
    {
        $folders = Option::fromValue(implode("\n", $access->folders));

        return [
            CreationFieldData::choices(
                'tools',
                __('profiles.form.access_fields.label.tools'),
                __('profiles.form.every_tool'),
                self::toolOptions(),
                array_column($access->tools, 'value'),
            ),
            CreationFieldData::choices(
                'journalTools',
                __('profiles.form.access_fields.label.journal_tools'),
                __('profiles.form.every_journal_tool'),
                $this->journalToolOptions(),
                $access->journalTools,
                new Some(__('profiles.form.journal_tools_hint')),
            ),
            CreationFieldData::multiline(
                'folders',
                __('profiles.form.access_fields.label.folders_it_may'),
                __('profiles.form.every_folder'),
                $folders,
                new Some(__('profiles.form.folders_hint')),
            ),
            CreationFieldData::toggle(
                'canDispatchSubagents',
                __('profiles.form.journal_dispatch'),
                $access->canDispatchSubagents,
                __('profiles.form.journal_dispatch_hint'),
            ),
            CreationFieldData::toggle(
                'canDispatchNativeSubagents',
                __('profiles.form.native_dispatch'),
                $access->canDispatchNativeSubagents,
                __('profiles.form.native_dispatch_hint'),
                new Some('canDispatchSubagents'),
            ),
            ...$this->grantFields($access),
        ];
    }

    /**
     * One field for each grant that has something to choose, with what is chosen of it and still there.
     *
     * @param  ProfileAccessData  $access
     * @return list<CreationFieldData>
     */
    private function grantFields(ProfileAccessData $access): array
    {
        $fields = [];

        foreach ($this->grants->all() as $key => $grant) {
            $options = $grant->options();

            if ($options === []) {
                continue;
            }

            $values = array_column($options, 'value');
            $chosen = array_values(array_intersect($access->chosenOf($key), $values));
            $hint = new Some($grant->hint());

            $fields[] = CreationFieldData::choices(
                $key,
                $grant->label(),
                $grant->emptyText(),
                $options,
                $chosen,
                $hint,
            );
        }

        return $fields;
    }

    /**
     * What the driver's own tools do; the journal's tools have a field of their own.
     *
     * @return list<CreationOptionData>
     */
    private static function toolOptions(): array
    {
        $options = [];

        foreach (ToolType::cases() as $type) {
            if ($type->isNot(ToolType::Journal)) {
                $options[] = CreationOptionData::from([
                    'value' => $type->value,
                    'label' => Str::ucfirst($type->label()),
                ]);
            }
        }

        return $options;
    }

    /**
     * Every tool of the journal by its name.
     *
     * @return list<CreationOptionData>
     */
    private function journalToolOptions(): array
    {
        return array_map(
            static fn (string $name): CreationOptionData => CreationOptionData::from([
                'value' => $name,
                'label' => $name,
            ]),
            $this->tools->names(),
        );
    }

    /**
     * One option for each label, which gives its key.
     *
     * @param  array<string, string>  $labels
     * @return list<CreationOptionData>
     */
    private static function optionsOf(array $labels): array
    {
        $options = [];

        foreach ($labels as $key => $label) {
            $options[] = CreationOptionData::from([
                'value' => $key,
                'label' => $label,
            ]);
        }

        return $options;
    }
}
