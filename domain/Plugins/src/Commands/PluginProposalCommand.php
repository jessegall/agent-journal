<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands;

use App\Engine\Bus\Command;
use Domain\Plugins\Resources\PluginProposalResource;

/**
 * A command about a plugin an agent proposed.
 *
 * @extends Command<PluginProposalResource>
 */
abstract readonly class PluginProposalCommand extends Command {}
