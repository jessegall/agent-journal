<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepProviderIcon;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Dto\FoundIcon;
use Domain\Integrations\Models\ServiceIcon;

/**
 * Keeps the icon that was found on the site of a provider, or that none was.
 *
 * @extends Command<ServiceIcon>
 */
#[InternalCommand]
final readonly class KeepProviderIconCommand extends Command
{
    /**
     * @param  string  $host
     * @param  Option<FoundIcon>  $found
     */
    public function __construct(public string $host, public Option $found = new None()) {}
}
