<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A model whose records have a number the user calls them by, such as rule 12, or message 3 of an inbox for a child model.
 * Its scopes come from MatchesNumber.
 */
interface SequentialRecord {}
