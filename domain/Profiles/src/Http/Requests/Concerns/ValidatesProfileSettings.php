<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests\Concerns;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use Closure;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Support\ProfileGrantRegistry;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\ImageFilters;
use Illuminate\Validation\Rule;

/**
 * The rules of the settings the pages of a profile send alike: what its agents may use, its checks and its image.
 */
trait ValidatesProfileSettings
{
    /**
     * The rules of what the agents may use, of each check and of the image picked.
     *
     * @param  ToolIndex  $tools
     * @param  ProfileGrantRegistry  $grants
     * @param  ProfileAccessData  $access  what the profile allows before the change
     * @return array<string, mixed>
     */
    private function settingRules(
        ToolIndex $tools,
        ProfileGrantRegistry $grants,
        ProfileAccessData $access,
    ): array {
        return [
            'access' => ['sometimes', 'array'],
            'access.tools' => ['array'],
            'access.tools.*' => [Rule::in(array_column(ToolType::cases(), 'value'))],
            'access.journalTools' => ['array'],
            'access.journalTools.*' => [Rule::in([...$tools->names(), ...$access->journalTools])],
            'access.folders' => ['array'],
            'access.folders.*' => ['string'],
            'access.onlyReads' => ['boolean'],
            'access.onlyCommits' => ['boolean'],
            'access.canStartAgents' => ['boolean'],
            'access.canStartNativeAgents' => ['boolean'],
            'access.canOpenAddresses' => ['boolean'],
            'access.addresses' => ['array'],
            'access.addresses.*.address' => ['required', 'string'],
            'access.addresses.*.port' => ['required', 'integer'],
            'access.grants' => ['array'],
            ...$this->grantRules($grants, $access),
            'requirements' => ['sometimes', 'array'],
            'requirements.*.name' => ['required', 'string', 'max:60'],
            'requirements.*.command' => ['required', 'string', 'max:500'],
            'toolkitImageId' => ['sometimes', 'nullable', 'string', 'max:26', $this->existingImage(...)],
        ];
    }

    /**
     * Refuses an image that does not exist.
     */
    private function existingImage(string $attribute, mixed $value, Closure $fail): void
    {
        $images = $this->makeApi(ToolkitsApi::class);

        if (is_string($value) && ! $images->exists(ImageFilters::all()->only($value))) {
            $fail(__('core.policy.unavailable'));
        }
    }

    /**
     * What can be chosen of each grant: what is offered now of what was sent, and what the profile has already.
     *
     * @param  ProfileGrantRegistry  $grants
     * @param  ProfileAccessData  $access
     * @return array<string, mixed>
     */
    private function grantRules(ProfileGrantRegistry $grants, ProfileAccessData $access): array
    {
        $rules = [];

        foreach ($grants->all() as $key => $grant) {
            $sent = array_values(array_filter($this->array("access.grants.{$key}"), is_string(...)));
            $allowed = [...$grant->offeredAmong($sent), ...$access->chosenOf($key)];

            $rules["access.grants.{$key}"] = ['array'];
            $rules["access.grants.{$key}.*"] = [Rule::in($allowed)];
        }

        return $rules;
    }
}
