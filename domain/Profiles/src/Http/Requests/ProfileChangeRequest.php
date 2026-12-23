<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Mcp\Contracts\ToolIndex;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Http\Requests\Concerns\ValidatesProfileSettings;
use Domain\Profiles\Support\ProfileGrantRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * One change made in place on a profile's page: its name, its brief, what it runs on, what it may use or its checks.
 * A new driver without a model brings that driver's first model and its usual effort.
 */
#[Scoped]
final class ProfileChangeRequest extends ProfileRequest
{
    use ValidatesProfileSettings;

    /**
     * Only what is sent is checked; what is sent must be filled.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        $providers = $this->makeApi(AccountProviderRegistry::class);
        $tools = $this->makeApi(ToolIndex::class);
        $grants = $this->makeApi(ProfileGrantRegistry::class);

        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'brief' => ['sometimes', 'required', 'string'],
            'driver' => ['sometimes', 'required', 'string', Rule::in($providers->keys())],
            'model' => ['sometimes', 'required', 'string', 'max:64'],
            'effort' => ['sometimes', 'required', 'string', 'max:32'],
            ...self::settingRules($tools, $grants, $this->record()->access),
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
