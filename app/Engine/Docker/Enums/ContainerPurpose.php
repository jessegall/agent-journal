<?php

declare(strict_types=1);

namespace App\Engine\Docker\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a container the journal starts is for.
 */
enum ContainerPurpose: string
{
    use ComparesSelf;

    case Agent = 'agent';
    case Driver = 'driver';
    case SignIn = 'sign-in';
    case Docker = 'docker';
    case Task = 'task';

    /**
     * The words for it on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Agent => __('core.pages.settings.services.purposes.agent'),
            self::Driver => __('core.pages.settings.services.purposes.driver'),
            self::SignIn => __('core.pages.settings.services.purposes.sign_in'),
            self::Docker => __('core.pages.settings.services.purposes.docker'),
            self::Task => __('core.pages.settings.services.purposes.task'),
        };
    }
}
