<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Contracts;

/**
 * Where a scope takes its value from: a value of the running command, event, route or page, or a resolver that reads
 * the record the value belongs to.
 */
interface ScopeSource {}
