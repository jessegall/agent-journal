<?php

declare(strict_types=1);

namespace App\Engine\States;

/**
 * A state or one of its behaviours: a method marked #[Hook(HookType::...)] answers that type of hook call with
 * answers, context lines, child states and commands, and a method named on<Event> handles that event.
 */
abstract class StateReceiver {}
