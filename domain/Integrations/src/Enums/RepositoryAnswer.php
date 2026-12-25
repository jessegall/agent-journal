<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The answer of the user of an account to a repository somebody wants to reach with it.
 */
enum RepositoryAnswer: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case OneChat = 'one_chat';
    case EveryChat = 'every_chat';
    case Denied = 'denied';

    /**
     * The answer in a word, as a card names it afterwards.
     */
    public function label(): string
    {
        return __("integrations.repository_request.given.{$this->value}");
    }
}
