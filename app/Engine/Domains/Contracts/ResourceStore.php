<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * The way into a domain, or into a part of the engine, from outside it: every method reads the records through a
 * query or dispatches a command, and nothing else.
 */
interface ResourceStore {}
