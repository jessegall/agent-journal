<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Settings\SettingDeclaration;
use Laravel\Mcp\Server\Tool;

/**
 * A domain built on the engine: the one class another domain, a page, a listener or a tool uses. Its
 * attribute Registers names every class the domain adds; nothing is found by scanning.
 */
interface Domain
{
    /**
     * The domain's name as users read it, such as Memory.
     */
    public function title(): string;

    /**
     * A short introduction of what the domain does for a user, shown under its title.
     */
    public function description(): string;

    /**
     * The domains this one cannot work without, and those it has something extra for.
     */
    public function dependencies(): DependencyDeclaration;

    /**
     * The listeners of the domain, by the event each handles.
     *
     * @return array<class-string, list<class-string>>
     */
    public function listeners(): array;

    /**
     * The folder of the domain's migrations.
     */
    public function migrations(): string;

    /**
     * The domain's route files, loaded with the web middleware.
     *
     * @return list<string>
     */
    public function routes(): array;

    /**
     * The settings the domain reads, each with its default.
     *
     * @return list<SettingDeclaration>
     */
    public function settings(): array;

    /**
     * The pages the domain puts in the side navigation.
     */
    public function navigation(): Navigation;
}
