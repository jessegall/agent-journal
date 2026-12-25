<?php

declare(strict_types=1);

namespace Domain\Tags\Commands;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Command;
use Domain\Tags\Models\Tag;

/**
 * The base of every change to the tags, which run one at a time.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
#[SerializedBy(Tag::class)]
abstract readonly class TagCommand extends Command {}
