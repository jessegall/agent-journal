<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on an artifact.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class ArtifactCommand extends Command {}
