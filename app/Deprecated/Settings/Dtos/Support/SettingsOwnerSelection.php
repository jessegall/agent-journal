<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Dtos\Support;

/**
 * The settings of these owners, such as the installation and one project.
 *
 * @deprecated
 */
final readonly class SettingsOwnerSelection
{
    /**
     * @param  list<string>  $owners
     */
    public function __construct(public array $owners) {}
}
