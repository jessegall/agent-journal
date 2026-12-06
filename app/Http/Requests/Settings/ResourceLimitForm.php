<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Docker\Contracts\DockerApi;
use App\Docker\Data\MachineCapacity;
use App\Settings\CoreSettingCatalogue;
use App\Settings\ResourceLimitCatalogue;
use App\Settings\Setting\SettingRegistry;
use Illuminate\Validation\Validator;

final readonly class ResourceLimitForm
{
    public function __construct(private CoreSettingCatalogue $catalogue, private DockerApi $docker) {}

    public function validate(SaveSettingsRequest $request, Validator $validation): void
    {
        if ($validation->errors()->isNotEmpty() || $request->owner() !== SettingRegistry::CORE) {
            return;
        }

        $limits = array_filter($request->values(), $this->isLimit(...), ARRAY_FILTER_USE_KEY);

        if ($limits === []) {
            return;
        }

        $capacity = $this->docker->machineCapacity();

        foreach ($limits as $key => $text) {
            $this->check($validation, (string) $key, $text, $capacity);
        }
    }

    private function isLimit(int|string $key): bool
    {
        if (! is_string($key)) {
            return false;
        }

        return $this->catalogue->resources->isCpu($key) || $this->catalogue->resources->isMemory($key);
    }

    private function check(Validator $validation, string $key, mixed $text, MachineCapacity $capacity): void
    {
        $cpu = $this->catalogue->resources->isCpu($key);
        $maximum = $cpu ? $capacity->cores : $capacity->memoryBytes / ResourceLimitCatalogue::BYTES_PER_GIGABYTE;
        $pattern = $cpu ? '/^\d+(?:\.[05])?$/' : '/^\d+$/';

        if (! is_string($text) || preg_match($pattern, $text) !== 1) {
            $validation->errors()->add($key, 'Enter a valid resource limit.');

            return;
        }

        if ((float) $text > $maximum) {
            $validation->errors()->add($key, 'More than this computer has');
        }
    }
}
