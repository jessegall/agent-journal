<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Drivers\Enums\ToolType;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\Contracts\ToolkitImageContract;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Illuminate\Container\Container;
use Illuminate\Support\Str;

/**
 * A profile as the reader beside its list shows it, built from the model.
 */
final class ProfileReaderData extends RecordReaderData
{
    /**
     * The profile with its driver, its model and effort, what it allows and its brief.
     */
    public static function fromProfile(Profile $profile): RecordReaderData
    {
        $access = $profile->access;
        $tools = array_map(static fn (ToolType $type): string => $type->label(), $access->tools);

        return self::titled($profile->name)
            ->withIcon(Icon::IdCard)
            ->withMeta(__('profiles.from_profile.with_meta', ['number' => $profile->number]))
            ->withField(__('profiles.reader_driver'), $profile->driver->label())
            ->withField(__('profiles.reader_model'), $profile->driver->modelLabel($profile->model))
            ->withField(__('profiles.reader_effort'), $profile->driver->effortLabel($profile->effort))
            ->withField(__('profiles.reader_tools'), Str::ucfirst(self::listOf($tools)))
            ->withField(__('profiles.reader_journal_tools'), self::listOf($access->journalTools))
            ->withField(__('profiles.reader_folders'), self::listOf($access->folders))
            ->withField(__('profiles.reader_addresses'), self::addressesOf($access))
            ->withField(__('profiles.reader_open_addresses'), self::switchOf($access->canOpenAddresses))
            ->withField(__('profiles.reader_journal_dispatch'), self::switchOf($access->canDispatchSubagents))
            ->withField(__('profiles.reader_native_dispatch'), self::switchOf($access->canDispatchNativeSubagents))
            ->withField(__('profiles.image.label'), self::imageOf($profile))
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
            return __('profiles.no_requirements');
        }

        return $requirements->map(
            static fn (ProfileRequirementData $requirement): string => "{$requirement->name}: {$requirement->command}",
        )->implode(', ');
    }

    /**
     * The name of the image the profile picked, or that its agents start on the bare agent image.
     */
    private static function imageOf(Profile $profile): string
    {
        $images = Container::getInstance()->make(ToolkitsApi::class);

        return $profile->toolkit_image_id
            ->flatMap($images->findById(...))
            ->map(static fn (ToolkitImageContract $image): string => $image->name)
            ->getOrElse(__('profiles.image.bare'));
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
            return __('profiles.everything');
        }

        return implode(', ', $names);
    }

    /**
     * The addresses its agents may reach as one line, or that none was added.
     */
    private static function addressesOf(ProfileAccessData $access): string
    {
        if ($access->addresses === []) {
            return __('profiles.reader_addresses_none');
        }

        return implode(', ', $access->addressLabels());
    }

    /**
     * A switch of the profile as the reader shows it.
     */
    private static function switchOf(bool $isOn): string
    {
        $key = $isOn ? 'profiles.reader.on' : 'profiles.reader.off';

        return __($key);
    }
}
