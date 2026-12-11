<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveDocTag;

/**
 * A class whose comment keeps its text.
 *
 * @deprecated
 */
final class Shelf {}

/**
 * @deprecated
 */
interface Stocked {}
