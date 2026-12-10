<?php

declare(strict_types=1);

namespace App\Engine\States;

/**
 * A reusable receiver a state lists in its behaviours: it holds readonly settings and reaches its owner's values
 * through what it was given, and answers on its owner's frame. Only the state keeps progress.
 */
abstract class Behaviour extends StateReceiver {}
