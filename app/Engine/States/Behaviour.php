<?php

declare(strict_types=1);

namespace App\Engine\States;

/**
 * A reusable receiver a state lists in its behaviours. It holds readonly settings and a reference to its owner, answers
 * on its owner's frame, and leaves all progress to the state.
 */
abstract class Behaviour extends StateReceiver {}
