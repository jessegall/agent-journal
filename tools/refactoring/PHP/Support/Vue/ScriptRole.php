<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

/**
 * How a template uses a name of its script.
 */
enum ScriptRole
{
    case Import;
    case Value;
    case Model;
    case Action;
    case Emitter;
}
