<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests\Concerns;

use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Contracts\ToolIndex;
use Domain\Profiles\Support\ProfileGrantRegistry;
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
     * @return array<string, mixed>
     */
    private static function settingRules(ToolIndex $tools, ProfileGrantRegistry $grants): array
    {
        return [
            'access' => ['sometimes', 'array'],
            'access.tools' => ['array'],
            'access.tools.*' => [Rule::in(array_column(ToolType::cases(), 'value'))],
            'access.journalTools' => ['array'],
            'access.journalTools.*' => [Rule::in($tools->names())],
            'access.folders' => ['array'],
            'access.folders.*' => ['string'],
            'access.canDispatchSubagents' => ['boolean'],
            'access.canDispatchNativeSubagents' => ['boolean'],
            'access.canOpenAddresses' => ['boolean'],
            'access.addresses' => ['array'],
            'access.addresses.*.address' => ['required', 'string'],
            'access.addresses.*.port' => ['required', 'integer'],
            'access.grants' => ['array'],
            ...self::grantRules($grants),
            'requirements' => ['sometimes', 'array'],
            'requirements.*.name' => ['required', 'string', 'max:60'],
            'requirements.*.command' => ['required', 'string', 'max:500'],
            'toolkitImageId' => ['sometimes', 'nullable', 'string', 'max:26'],
        ];
    }

    /**
     * What can be chosen of each grant.
     *
     * @param  ProfileGrantRegistry  $grants
     * @return array<string, mixed>
     */
    private static function grantRules(ProfileGrantRegistry $grants): array
    {
        $rules = [];

        foreach ($grants->all() as $key => $grant) {
            $rules["access.grants.{$key}"] = ['array'];
            $rules["access.grants.{$key}.*"] = [Rule::in(array_column($grant->options(), 'value'))];
        }

        return $rules;
    }
}
