<?php

declare(strict_types=1);

namespace Tests\Fixtures\RouteParameters;

/**
 * Fixture callers that name their route in a class constant and miss its parameter, and that pass a chosen view as a
 * query value, which RouteParametersTest names.
 */
final readonly class ConstantNamedCall
{
    private const string ACCOUNT_PAGE = 'accounts.account';

    public function address(): string
    {
        return route(self::ACCOUNT_PAGE, ['accountId' => 'account-1']);
    }

    public function tabAddress(): string
    {
        return route('reminders.list', ['tab' => 'due']);
    }
}
