<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Services\Data\ServiceLogData;
use App\Deprecated\Http\Requests\Services\Data\ServiceLogInput;
use App\Deprecated\Http\Requests\Services\ServiceLogReader;
use App\Deprecated\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<ServiceLogData|null>
 */
#[Scoped]
final class ServiceLogDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SettingsRequest $request,
        private readonly ServiceLogReader $logs,
    ) {}

    protected function resolveValue(): ServiceLogData|null
    {
        $service = $this->request->service();

        if (! $this->hasService($service)) {
            return null;
        }

        $input = ServiceLogInput::validateAndCreate(['group' => $this->request->serviceGroup(), 'name' => $service]);

        return ($this->logs)($input);
    }

    /**
     * @phpstan-assert-if-true !'' $service
     */
    private function hasService(string $service): bool
    {
        return $service !== '';
    }
}
