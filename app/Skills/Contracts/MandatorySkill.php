<?php

declare(strict_types=1);

namespace App\Skills\Contracts;

/**
 * A skill every agent it is handed to must read whole when its session first runs, before its work.
 *
 * @deprecated
 */
interface MandatorySkill extends Skill {}
