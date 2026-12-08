<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

/**
 * A scope that may stand above a class: it narrows every read of the class the way a tenant scope does, such as the
 * signed-in actor's records, the records of the command's inbox, or the records due for pruning.
 */
interface ClassScope extends Scope {}
