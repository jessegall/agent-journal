<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Why a check of a repository at GitHub was refused.
 */
enum CheckRefusal: string
{
    case Unreadable = 'unreadable';
    case BranchGone = 'branch_gone';
    case TokenRefused = 'token_refused';
    case AccountUnusable = 'account_unusable';
    case Unreachable = 'unreachable';

    /**
     * The reason a refusal of the check stands for.
     */
    public static function of(DomainRefusal $refusal): self
    {
        return match ($refusal->refusal) {
            'import.unreadable' => self::Unreadable,
            'import.branch_gone' => self::BranchGone,
            'import.token_expired', 'integration.token_refused', 'integration.sign_in_again',
            'integration.reconnect' => self::TokenRefused,
            'import.listing_failed', 'integration.not_answering', 'integration.throttled',
            'integration.retry', 'integration.wrong_answer' => self::Unreachable,
            default => self::AccountUnusable,
        };
    }

    /**
     * The reason in words, about the repository and branch checked.
     *
     * @param  string  $repository
     * @param  Option<string>  $branch
     * @return string
     */
    public function words(string $repository, Option $branch = new None()): string
    {
        $values = ['repository' => $repository];

        foreach ($branch as $name) {
            $values['branch'] = $name;
        }

        return __("integrations.check_refusal.{$this->value}", $values);
    }
}
