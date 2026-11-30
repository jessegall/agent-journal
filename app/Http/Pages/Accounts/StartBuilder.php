<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Pages\Accounts\Start as StartAccountPageData;
use App\Web\Creation\SurfaceContext;

use App\Accounts\Contracts\AccountStarts;
use App\Accounts\Data\StartAccountData;
use App\Accounts\Exceptions\AccountStartMissing;
use App\Http\Pages\Accounts\AccountStartsShow;
use App\Http\Requests\Profiles\StartAccountPageRequest;
use App\Models\Accounts\Account;
use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextPageBuilder;

/**
 * Shows the account a start ran with, read through the owner-only account starts, and its label from the saved accounts; a
 * removed account is still found, under the label it had when it was removed.
 */
final readonly class StartBuilder implements ContextPageBuilder
{
    private const int MOST_USES = 200;

    public function __construct(
        private PageFormRequests $requests,
        private AccountStarts $uses,
        private AccountStartsShow $layout,
    ) {}

    /**
     * @throws AccountStartMissing
     */
    public function build(SurfaceContext $context): StartAccountPageData
    {
        $visit = $context->visit();

        $input = $this->requests->forVisit(StartAccountPageRequest::class, $visit);

        $sessionId = $input->sessionId();
        $identity = $this->uses->accountOf($sessionId, Account::linkType());
        $account = Account::query()->whereKey($identity->id)->firstOrFail();

        foreach ($this->uses->history($identity, self::MOST_USES) as $use) {
            if ($use->sessionId === $sessionId) {
                $shown = $this->layout->of(StartAccountData::build()->useOf($use, $account)->finish());

                return StartAccountPageData::build()->shown($shown)->finish();
            }
        }

        throw AccountStartMissing::forSession($sessionId, Account::linkType(), 0);
    }
}
