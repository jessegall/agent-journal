<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Contracts\ToolIndex;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Support\ProfileGrantRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The filled form of a profile, a new one or a changed one.
 */
final class ProfileFormRequest extends FormRequest
{
    /**
     * What an agent starts with is filled in; what it may use is left empty to allow everything.
     *
     * @param  AccountProviderRegistry  $providers
     * @param  ToolIndex  $tools
     * @param  ProfileGrantRegistry  $grants
     * @return array<string, mixed>
     */
    public function rules(AccountProviderRegistry $providers, ToolIndex $tools, ProfileGrantRegistry $grants): array
    {
        $toolTypes = array_column(ToolType::cases(), 'value');

        return [
            'name' => ['required', 'string', 'max:120'],
            'driver' => ['required', 'string', Rule::in($providers->keys())],
            'model' => ['required', 'string', 'max:64'],
            'effort' => ['sometimes', 'string', 'max:32'],
            'brief' => ['required', 'string'],
            'tools' => ['array'],
            'tools.*' => [Rule::in($toolTypes)],
            'journalTools' => ['array'],
            'journalTools.*' => [Rule::in($tools->names())],
            'folders' => ['nullable', 'string'],
            'canDispatchSubagents' => ['required', 'boolean'],
            'canDispatchNativeSubagents' => [
                'required',
                'boolean',
                Rule::when($this->isJournalDispatchOff(), ['declined']),
            ],
            'requirements' => ['array'],
            'requirements.*.name' => ['required', 'string', 'max:60'],
            'requirements.*.command' => ['required', 'string', 'max:500'],
            ...self::grantRules($grants),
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
            $values = array_column($grant->options(), 'value');

            $rules[$key] = ['array'];
            $rules["{$key}.*"] = [Rule::in($values)];
        }

        return $rules;
    }

    /**
     * The new profile the form describes.
     */
    public function profile(): CreateProfileData
    {
        return CreateProfileData::validateAndCreate($this->values());
    }

    /**
     * The changes the form makes to a profile: every value it holds.
     */
    public function changes(): UpdateProfileData
    {
        return UpdateProfileData::validateAndCreate($this->values());
    }

    /**
     * Everything the form holds, under the names of the profile.
     *
     * @return array<string, mixed>
     */
    private function values(): array
    {
        return [
            ...$this->safe(['name', 'driver', 'model', 'effort', 'brief']),
            'access' => $this->access(),
            'requirements' => $this->array('requirements'),
            'excludedInstructions' => $this->array('excludedInstructions'),
        ];
    }

    /**
     * Whether the form turns journal subagents off, so native subagents must stay off too.
     */
    private function isJournalDispatchOff(): bool
    {
        return ! $this->boolean('canDispatchSubagents');
    }

    /**
     * What an agent of the profile may use, its folders one on each line.
     */
    private function access(): ProfileAccessData
    {
        $lines = $this->string('folders')->explode("\n");
        $grantKeys = array_keys($this->container->make(ProfileGrantRegistry::class)->all());

        return ProfileAccessData::from([
            'tools' => $this->array('tools'),
            'journalTools' => $this->array('journalTools'),
            'folders' => $lines->all(),
            'canDispatchSubagents' => $this->boolean('canDispatchSubagents'),
            'canDispatchNativeSubagents' => $this->boolean('canDispatchNativeSubagents'),
            'grants' => array_filter($this->only($grantKeys)),
        ]);
    }
}
