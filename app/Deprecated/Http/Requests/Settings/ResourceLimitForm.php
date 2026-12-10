<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Settings;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Deprecated\Settings\CoreSettingCatalogue;
use App\Deprecated\Settings\ResourceLimitCatalogue;
use App\Deprecated\Settings\Setting\SettingRegistry;
use Illuminate\Validation\Validator;
use App\Deprecated\Http\Requests\Settings\SaveSettingsRequest;

/**
 * @deprecated
 */
final readonly class ResourceLimitForm
{
    public function __construct(private CoreSettingCatalogue $catalogue, private DockerService $docker) {}

    public function validate(SaveSettingsRequest $request, Validator $validation): void
    {
        if ($this->needsNoLimitValidation($validation, $request)) {
            return;
        }

        $limits = array_filter($request->values(), $this->isLimit(...), ARRAY_FILTER_USE_KEY);

        if (! $this->hasLimits($limits)) {
            return;
        }

        $capacity = $this->docker->machineCapacity();

        foreach ($limits as $key => $text) {
            $this->validateLimit($validation, (string) $key, $text, $capacity);
        }
    }

    private function isLimit(int|string $key): bool
    {
        if (! $this->isKeyText($key)) {
            return false;
        }

        return $this->catalogue->resources->isCpu($key) || $this->catalogue->resources->isMemory($key);
    }

    private function validateLimit(Validator $validation, string $key, mixed $text, MachineCapacityData $capacity): void
    {
        $cpu = $this->catalogue->resources->isCpu($key);
        $maximum = $cpu ? $capacity->cores : $capacity->memoryBytes / ResourceLimitCatalogue::BYTES_PER_GIGABYTE;
        $pattern = $cpu ? '/^\d+(?:\.[05])?$/' : '/^\d+$/';

        if ($this->hasInvalidLimitFormat($text, $pattern)) {
            $validation->errors()->add($key, 'Enter a valid resource limit.');

            return;
        }

        if ($this->exceedsResourceMaximum($text, $maximum)) {
            $validation->errors()->add($key, 'More than this computer has');
        }
    }

    /** @phpstan-assert-if-true string $key */
    private function isKeyText(int|string $key): bool
    {
        return is_string($key);
    }

    /** @phpstan-assert-if-true !array{} $limits */
    private function hasLimits(mixed $limits): bool
    {
        return $limits !== [];
    }

    private function needsNoLimitValidation(
        Validator $validation,
        SaveSettingsRequest $request,
    ): bool {
        return $validation->errors()->isNotEmpty() || $request->owner() !== SettingRegistry::CORE;
    }

    /** @phpstan-assert-if-false =string $text */
    private function hasInvalidLimitFormat(mixed $text, string $pattern): bool
    {
        return ! is_string($text) || preg_match($pattern, $text) !== 1;
    }

    private function exceedsResourceMaximum(string $text, mixed $maximum): bool
    {
        return (float) $text > $maximum;
    }
}
