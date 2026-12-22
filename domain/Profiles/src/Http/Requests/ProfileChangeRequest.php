<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Contracts\ToolIndex;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Support\ProfileGrantRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One change made in place on a profile's page: its name, its brief, what it runs on, what it may use or its checks.
 * A new driver without a model brings that driver's first model and its usual effort.
 */
final class ProfileChangeRequest extends FormRequest
{
    /**
     * Only what is sent is checked; what is sent must be filled.
     *
     * @param  AccountProviderRegistry  $providers
     * @param  ToolIndex  $tools
     * @param  ProfileGrantRegistry  $grants
     * @return array<string, mixed>
     */
    public function rules(AccountProviderRegistry $providers, ToolIndex $tools, ProfileGrantRegistry $grants): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'brief' => ['sometimes', 'required', 'string'],
            'driver' => ['sometimes', 'required', 'string', Rule::in($providers->keys())],
            'model' => ['sometimes', 'required', 'string', 'max:64'],
            'effort' => ['sometimes', 'required', 'string', 'max:32'],
            'access' => ['sometimes', 'array'],
            'access.tools' => ['array'],
            'access.tools.*' => [Rule::in(array_column(ToolType::cases(), 'value'))],
            'access.journalTools' => ['array'],
            'access.journalTools.*' => [Rule::in($tools->names())],
            'access.folders' => ['array'],
            'access.folders.*' => ['string'],
            'access.canDispatchSubagents' => ['boolean'],
            'access.canDispatchNativeSubagents' => ['boolean'],
            'access.grants' => ['array'],
            ...self::grantRules($grants),
            'requirements' => ['sometimes', 'array'],
            'requirements.*.name' => ['required', 'string', 'max:60'],
            'requirements.*.command' => ['required', 'string', 'max:500'],
            'toolkitImageId' => ['sometimes', 'nullable', 'string', 'max:26'],
        ];
    }

    /**
     * The change to the profile.
     */
    public function changes(): UpdateProfileData
    {
        $changes = [...$this->validated(), ...$this->driverStart(), ...$this->imagePick()];

        return UpdateProfileData::validateAndCreate($changes);
    }

    /**
     * The image picked, blank for the bare agent image; nothing when no image was picked.
     *
     * @return array<string, string>
     */
    private function imagePick(): array
    {
        if (! $this->has('toolkitImageId')) {
            return [];
        }

        return ['toolkitImageId' => $this->string('toolkitImageId')->toString()];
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

    /**
     * The model and effort a new driver starts on, when only the driver is sent.
     *
     * @return array<string, string>
     */
    private function driverStart(): array
    {
        if (! $this->filled('driver') || $this->filled('model')) {
            return [];
        }

        $provider = $this->container->make(AccountProviderRegistry::class)->of($this->string('driver')->toString());

        return [
            'model' => $provider->modelKeys()[0],
            'effort' => $provider->defaultEffort()->key(),
        ];
    }
}
