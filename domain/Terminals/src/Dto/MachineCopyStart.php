<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Projects\Enums\BundleSource;

/**
 * The files and run settings a new machine copy needs.
 */
final class MachineCopyStart extends JournalDto
{
    /**
     * @param  AccountProvider  $provider
     * @param  string  $role
     * @param  BundleSource  $source
     * @param  bool  $returnToProject
     * @param  Option<RunOrigin>  $parent
     * @param  Option<string>  $commit
     */
    public function __construct(
        public readonly AccountProvider $provider,
        public readonly string $role,
        public readonly BundleSource $source,
        public readonly bool $returnToProject,
        public readonly Option $parent = new None(),
        public readonly Option $commit = new None(),
    ) {}
}
