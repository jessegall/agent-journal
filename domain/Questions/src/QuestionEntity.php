<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Entity;

/**
 * Belongs to the Questions domain: its commands and events. Only classes inside Domain\Questions implement it.
 */
interface QuestionEntity extends Entity {}
