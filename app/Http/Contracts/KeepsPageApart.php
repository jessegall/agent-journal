<?php

declare(strict_types=1);

namespace App\Http\Contracts;

/**
 * A page's middleware that gives the page a version of its own, so it is always loaded whole.
 */
interface KeepsPageApart {}
