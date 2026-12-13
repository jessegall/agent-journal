<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\SettingDeclaration;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Settings\Contracts\SettingsProvider;

final class SettingDeclarationDomain extends Domain implements SettingsProvider
{
    public function description(): string
    {
        return 'A fixture domain that declares settings.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function settings(): GreetingDefinition
    {
        return new GreetingDefinition();
    }
}
