<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Drivers\Enums\ToolType;
use App\Http\Data\RecordReaderData;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Str;

/**
 * A profile as the reader beside its list shows it, built from the model.
 */
final class ProfileReaderData extends RecordReaderData
{
    private const string READER_PROGRAM = 'Program';

    private const string READER_MODEL = 'Model';

    private const string READER_EFFORT = 'Effort';

    private const string READER_TOOLS = 'Tools';

    private const string EVERYTHING = 'All';

    private const string NO_REQUIREMENTS = 'None';

    /**
     * The profile with its program, its model and effort, what it allows and its brief.
     */
    public static function fromProfile(Profile $profile): RecordReaderData
    {
        $access = $profile->access;
        $tools = array_map(static fn (ToolType $type): string => $type->label(), $access->tools);

        return self::titled($profile->name)
            ->withMeta(__('profiles.from_profile.with_meta', ['number' => $profile->number]))
            ->withField(self::READER_PROGRAM, $profile->program)
            ->withField(self::READER_MODEL, $profile->model)
            ->withField(self::READER_EFFORT, $profile->effort)
            ->withField(self::READER_TOOLS, Str::ucfirst(self::listOf($tools)))
            ->withField(__('profiles.reader_journal_tools'), self::listOf($access->journalTools))
            ->withField(__('profiles.reader_folders'), self::listOf($access->folders))
            ->withField(__('profiles.reader_requirements'), self::requirementsOf($profile))
            ->withMarkdownBody($profile->brief);
    }

    /**
     * The profile's requirements as one line, or that there are none.
     */
    private static function requirementsOf(Profile $profile): string
    {
        $requirements = $profile->requirements->toCollection();

        if ($requirements->isEmpty()) {
            return self::NO_REQUIREMENTS;
        }

        return $requirements->map(static fn (ProfileRequirementData $requirement): string => "{$requirement->name}: {$requirement->command}")->implode(', ');
    }

    /**
     * The names as one line, or that everything is allowed when there are none.
     *
     * @param  list<string>  $names
     * @return string
     */
    private static function listOf(array $names): string
    {
        if ($names === []) {
            return self::EVERYTHING;
        }

        return implode(', ', $names);
    }
}
