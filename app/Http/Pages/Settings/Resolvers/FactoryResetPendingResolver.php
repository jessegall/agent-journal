<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Settings\SettingsRequest;
use App\Installation\FactoryResetAccountFile;
use Illuminate\Container\Attributes\Scoped;

/** @extends PageDataResolver<bool|null> */
#[Scoped]
final class FactoryResetPendingResolver extends PageDataResolver
{
    public function __construct(
        private readonly SettingsRequest $request,
        private readonly FactoryResetAccountFile $account,
    ) {}

    protected function resolveValue(): bool|null
    {
        if ($this->request->section() !== 'system') {
            return null;
        }

        return $this->account->isPending();
    }
}
