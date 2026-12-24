<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Options\Option;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\WholeChecks;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Container\Attributes\Scoped;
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
            'wholeChecks' => ['sometimes', Rule::enum(WholeChecks::class)],
            'paths' => ['sometimes', 'array', 'max:50'],
            'paths.*' => ['string', 'max:255'],
            'settings' => ['sometimes', 'array', 'max:50'],
            'cleared' => ['sometimes', 'string', 'max:64'],
        ];
    }

    /**
     * The project's settings with the change in them.
     */
    public function changed(ProjectPlugin $choice): UpdateProjectPluginSettingsData
    {
        $sent = Arr::map($this->array('settings'), $this->sentValue(...));

        $paths = Option::when($this->has('paths'), $this->sentPaths(...));

        $settings = Arr::except([...$choice->settings, ...$sent], $this->string('cleared')->toString());

        return UpdateProjectPluginSettingsData::new(
            $settings,
            $paths->getOrElse($choice->eligible_paths),
            $this->enum('checkRuns', CheckRuns::class) ?? $choice->check_runs,
            $this->integer('seenRevision'),
            $this->enum('wholeChecks', WholeChecks::class) ?? $choice->whole_checks,
        );
    }

    /**
     * The paths as the page sent them.
     *
     * @return list<string>
     */
    private function sentPaths(): array
    {
        return array_map(strval(...), array_values($this->array('paths')));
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
