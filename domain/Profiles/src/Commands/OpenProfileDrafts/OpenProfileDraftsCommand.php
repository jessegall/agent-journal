<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\OpenProfileDrafts;

use App\Bus\Attributes\HandledBy;
use Domain\Profiles\ProfileCommand;

/**
 * Gives each of the profiles a draft when it has none. Only the commands that change a profile's draft run it.
 *
 * @extends ProfileCommand<null>
 */
#[HandledBy(OpenProfileDraftsHandler::class)]
final readonly class OpenProfileDraftsCommand extends ProfileCommand
{
    /**
     * @param  list<string>  $profiles
     */
    public function __construct(public array $profiles) {}
}
