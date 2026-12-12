<?php

declare(strict_types=1);

namespace Domain\Profiles\Http;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\Model;
use App\Engine\Drivers\Enums\ToolType;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Mcp\JournalServer;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Str;

/**
 * The form of a profile, empty for a new one or filled with the profile as it is.
 */
final readonly class ProfileForm
{
    /**
     * The word on the reader's Edit button.
     */
    public const string EDIT_LABEL = 'Edit';

    /**
     * What an empty part of the access means.
     */
    private const string EVERY_TOOL = 'None chosen: it may use every tool.';

    private const string EVERY_JOURNAL_TOOL = 'None chosen: it may use every tool of the journal.';

    private const string EVERY_FOLDER = "Every folder. Or one on each line, such as\ndocs";

    private const string JOURNAL_TOOLS_HINT = 'Reading and answering messages is always allowed.';

    private const string NO_REQUIREMENTS = 'None: it stops when it is done.';

    private const string REQUIREMENTS_HINT = 'An agent that changed files runs each of these itself and stops once they passed.';

    private const string FOLDERS_HINT = 'A command in the shell can still write anywhere. '
        .'Leave out the shell when folders matter.';

    /**
     * The form of a new profile.
     */
    public static function forNew(): CreationFormData
    {
        $model = Model::Sonnet->value;
        $fields = self::fieldsOf('', ClaudeAccountProvider::KEY, $model, '', ProfileAccessData::from([]), []);

        return CreationFormData::of('profiles.create', 'New profile', $fields, 'Create profile', route('profiles.store'));
    }

    /**
     * The form that changes the profile.
     */
    public static function forEdit(Profile $profile): CreationFormData
    {
        $title = "Edit profile {$profile->number}";
        $url = route('profiles.update', $profile->id);

        $fields = self::fieldsOf(
            $profile->name,
            $profile->program,
            $profile->model,
            $profile->brief,
            $profile->access,
            $profile->requirements->items(),
        );

        return CreationFormData::of('profiles.edit', $title, $fields, 'Save', $url);
    }

    /**
     * Every field of the form with the values it shows first: what an agent starts with, what it may use and what must
     * pass before it stops.
     *
     * @param  list<ProfileRequirementData>  $requirements
     * @return list<CreationFieldData>
     */
    private static function fieldsOf(
        string $name,
        string $program,
        string $model,
        string $brief,
        ProfileAccessData $access,
        array $requirements,
    ): array {
        return [
            ...self::startFields($name, $program, $model, $brief),
            ...self::accessFields($access),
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
            CreationFieldData::text('name', 'Name', 'Tests'),
            CreationFieldData::text('command', 'Command', 'composer test'),
        ];

        $entries = array_map(static fn (ProfileRequirementData $requirement): array => $requirement->toArray(), $requirements);

        return CreationFieldData::entries(
            'requirements',
            'Checks before it stops',
            self::NO_REQUIREMENTS,
            $columns,
            $entries,
            'Add a check',
            self::REQUIREMENTS_HINT,
        );
    }

    /**
     * What an agent of the profile starts with.
     *
     * @return list<CreationFieldData>
     */
    private static function startFields(string $name, string $program, string $model, string $brief): array
    {
        return [
            CreationFieldData::text('name', 'Name', 'Reviewer', $name),
            CreationFieldData::text('program', 'Program', 'claude or codex', $program),
            CreationFieldData::text('model', 'Model', 'The model it runs on', $model),
            CreationFieldData::multiline('brief', 'Brief', 'How an agent of this profile works', $brief),
        ];
    }

    /**
     * What an agent of the profile may use.
     *
     * @return list<CreationFieldData>
     */
    private static function accessFields(ProfileAccessData $access): array
    {
        $tools = array_column($access->tools, 'value');
        $folders = implode("\n", $access->folders);

        return [
            CreationFieldData::choices('tools', 'Tools', self::EVERY_TOOL, self::toolOptions(), $tools),
            CreationFieldData::choices(
                'journalTools',
                'Journal tools',
                self::EVERY_JOURNAL_TOOL,
                self::journalToolOptions(),
                $access->journalTools,
                self::JOURNAL_TOOLS_HINT,
            ),
            CreationFieldData::multiline(
                'folders',
                'Folders it may change',
                self::EVERY_FOLDER,
                $folders,
                self::FOLDERS_HINT,
            ),
        ];
    }

    /**
     * What the program's own tools do; the journal's tools have a field of their own.
     *
     * @return list<CreationOptionData>
     */
    private static function toolOptions(): array
    {
        $options = [];

        foreach (ToolType::cases() as $type) {
            if ($type !== ToolType::Journal) {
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
    private static function journalToolOptions(): array
    {
        return array_map(
            static fn (string $name): CreationOptionData => CreationOptionData::from([
                'value' => $name,
                'label' => $name,
            ]),
            JournalServer::toolNames(),
        );
    }
}
