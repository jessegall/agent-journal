<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\SettingDeclaration;

use App\Domains\Domain;
use App\Settings\Contracts\SettingsProvider;

final class SettingDeclarationDomain extends Domain implements SettingsProvider
{
    public function description(): string
    {
        return 'A fixture domain that declares settings.';
    }

    public function requires(): array
    {
        return [];
    }

    public function settings(): GreetingDefinition
    {
        return new GreetingDefinition();
    }
}
