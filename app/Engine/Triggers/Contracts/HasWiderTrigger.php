<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Contracts;

/**
 * A trigger about what is the actor's own, for which a rule about a chat has a wider trigger or words of its own.
 */
interface HasWiderTrigger extends Trigger {}
