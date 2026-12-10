<?php

declare(strict_types=1);

namespace App\Search\Contracts;

/**
 * The search over messages, which a domain declares as its searchable without naming Core's provider.
 *
 * @deprecated
 */
interface MessageSearch extends SearchProvider {}
