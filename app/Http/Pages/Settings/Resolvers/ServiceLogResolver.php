<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Services\Data\ServiceLogData;
use App\Http\Requests\Services\Data\ServiceLogInput;
use App\Http\Requests\Services\ServiceLogs;
use App\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<ServiceLogData|null>
 */
#[Scoped]
final class ServiceLogResolver extends PageDataResolver
{
    public function __construct(
        private readonly SettingsRequest $request,
        private readonly ServiceLogs $logs,
    ) {}

    protected function resolveValue(): ServiceLogData|null
    {
        $service = $this->request->service();

        if ($service === '') {
            return null;
        }

        $input = ServiceLogInput::validateAndCreate([
            'group' => $this->request->serviceGroup(),
            'name' => $service,
        ]);

        return ($this->logs)($input);
    }
}
