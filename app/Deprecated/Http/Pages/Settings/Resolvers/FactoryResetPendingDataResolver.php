<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Settings\SettingsRequest;
use App\Deprecated\Installation\FactoryResetStorage;
use App\Deprecated\Support\Files\Contracts\FileService;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<bool|null>
 */
#[Scoped]
final class FactoryResetPendingDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SettingsRequest $request,
        private readonly FactoryResetStorage $paths,
        private readonly FileService $files,
    ) {}

    protected function resolveValue(): bool|null
    {
        if ($this->isOutsideSystemSection()) {
            return null;
        }

        return $this->files->exists($this->paths->request)
            || $this->files->exists($this->paths->restoration);
    }

    private function isOutsideSystemSection(): bool
    {
        return $this->request->section() !== 'system';
    }
}
