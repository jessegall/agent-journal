<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a request for addresses.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class AddressRequestCommand extends Command {}
