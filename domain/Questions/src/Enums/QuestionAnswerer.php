<?php

declare(strict_types=1);

namespace Domain\Questions\Enums;

/**
 * Who may answer a question.
 */
enum QuestionAnswerer: string
{
    /**
     * A user, or an agent above the one that asks.
     */
    case Anyone = 'anyone';

    /**
     * Only a user.
     */
    case User = 'user';
}
