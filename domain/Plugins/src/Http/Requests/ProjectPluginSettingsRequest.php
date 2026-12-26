<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Options\Option;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\RunSchedule;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\FolderPatterns;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Override;

/**
 * One change made in place on the page of a project's plugin: when its checks run, how often they read the whole project, the files they are narrowed to, or
 * the value of one of its settings. A cleared setting has its default again; what is not sent stays as it is.
 */
#[Scoped]
final class ProjectPluginSettingsRequest extends ProjectPluginRequest
{
    /**
     * Only the shape is checked here; the release says which values fit.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'seenRevision' => ['required', 'integer', 'min:0'],
            'checkRuns' => ['sometimes', Rule::enum(CheckRuns::class)],
            'wholeRuns' => ['sometimes', Rule::enum(RunSchedule::class)],
            'checked' => ['sometimes', 'array', 'max:'.FolderPatterns::LIMIT],
            'checked.*' => ['string', 'max:255'],
            'leftOut' => ['sometimes', 'array', 'max:'.FolderPatterns::LIMIT],
            'leftOut.*' => ['string', 'max:255'],
            'settings' => ['sometimes', 'array', 'max:50'],
            'cleared' => ['sometimes', 'string', 'max:64'],
        ];
    }

    /**
     * Checks each folder that is new in its list: it lies in the project, and one to check holds a file the plugin read.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [$this->refuseMisfits(...)];
    }

    /**
     * Says under the field why a new folder does not fit.
     */
    private function refuseMisfits(Validator $validator): void
    {
        $choice = $this->record();
        $checked = array_values(array_diff($this->sentFolders('checked'), $choice->eligible_paths));
        $leftOut = array_values(array_diff($this->sentFolders('leftOut'), $choice->left_out_paths));

        if (! new ProjectFolders($checked, $leftOut)->areInProject()) {
            $validator->errors()->add('folder', __('plugins.project_plugin_settings_request.outside'));

            return;
        }

        foreach (Option::fromValue($choice->fileList) as $list) {
            $paths = $list->paths();

            if (array_any($checked, static fn (string $folder): bool => ! self::holdsAny($folder, $paths))) {
                $validator->errors()->add('folder', __('plugins.project_plugin_settings_request.no_matches'));
            }
        }
    }

    /**
     * Whether the folder holds one of the paths.
     *
     * @param  string  $folder
     * @param  list<string>  $paths
     * @return bool
     */
    private static function holdsAny(string $folder, array $paths): bool
    {
        return new FolderPatterns([$folder])->pathsIn($paths) !== [];
    }

    /**
     * The project's settings with the change in them.
     */
    public function changed(ProjectPlugin $choice): UpdateProjectPluginSettingsData
    {
        $sent = Arr::map($this->array('settings'), $this->sentValue(...));

        $checked = Option::when($this->has('checked'), fn (): array => $this->sentFolders('checked'));
        $leftOut = Option::when($this->has('leftOut'), fn (): array => $this->sentFolders('leftOut'));

        $settings = Arr::except([...$choice->settings, ...$sent], $this->string('cleared')->toString());

        return UpdateProjectPluginSettingsData::new(
            $settings,
            $checked->getOrElse($choice->eligible_paths),
            $this->enum('checkRuns', CheckRuns::class, $choice->check_runs),
            $this->integer('seenRevision'),
            $this->enum('wholeRuns', RunSchedule::class, $choice->whole_runs),
            $leftOut->getOrElse($choice->left_out_paths),
        );
    }

    /**
     * The folders of the list as the page sent them.
     *
     * @param  string  $list
     * @return list<string>
     */
    private function sentFolders(string $list): array
    {
        return array_map(strval(...), array_values($this->array($list)));
    }

    /**
     * The value as the page sent it; a text sent empty arrives as nothing and is an empty text again.
     */
    private function sentValue(mixed $value, string $key): mixed
    {
        if ($this->isNotFilled("settings.{$key}")) {
            return $this->string("settings.{$key}")->toString();
        }

        return $this->input("settings.{$key}");
    }
}
