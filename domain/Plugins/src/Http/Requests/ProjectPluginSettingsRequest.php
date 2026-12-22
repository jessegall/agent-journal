<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * One change made in place on the page of a project's plugin: when its checks run, the files they are narrowed to, or
 * the value of one of its settings. A cleared setting has its default again. What is not sent
 * stays as it is.
 */
final class ProjectPluginSettingsRequest extends FormRequest
{
    /**
     * Only the shape is checked here; the release says which values fit.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'seenRevision' => ['required', 'integer', 'min:0'],
            'checkRuns' => ['sometimes', Rule::enum(CheckRuns::class)],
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
        $sent = array_map(self::sentValue(...), (array) $this->validated('settings', []));

        return UpdateProjectPluginSettingsData::new(
            Arr::except([...$choice->settings, ...$sent], $this->string('cleared')->toString()),
            $this->has('paths') ? array_values($this->array('paths')) : $choice->eligible_paths,
            $this->enum('checkRuns', CheckRuns::class) ?? $choice->check_runs,
            $this->integer('seenRevision'),
        );
    }

    /**
     * The value as the page sent it; a text sent empty arrives as nothing and is an empty text again.
     */
    private static function sentValue(mixed $value): mixed
    {
        return $value ?? '';
    }
}
