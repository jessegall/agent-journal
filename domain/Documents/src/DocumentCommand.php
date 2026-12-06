<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Documents domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class DocumentCommand extends Command implements CommandEntity, DocumentEntity {}
