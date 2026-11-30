<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Pages\Accounts\Index as AccountsPageData;
use App\Web\Creation\SurfaceContext;

use App\Accounts\AccountList;
use App\Http\Components\Slot\SlotReference;
use App\Http\Pages\Accounts\AccountsIndex;
use App\Http\Requests\Profiles\AccountsInput;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceAttributeMap;
use App\Web\Creation\SurfacePayload;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Redirector;
use App\Support\ClientDeclarations;

final readonly class IndexBuilder implements ContextPageBuilder
{
    public const string PAGE = 'accounts.accounts';

    public function __construct(
        private AccountList $accounts,
        private AccountsIndex $layout,
        private SurfaceAttributeMap $policies,
        private Redirector $redirects,
        private ClientDeclarations $declarations,
    ) {}

    public function build(SurfaceContext $context): AccountsPageData
    {
        $visit = $context->visit();

        $input = new SurfacePayload($context, [])->validatedInput(AccountsInput::class);
        $policy = $this->policies->forPage(AccountsPageData::class);
        $chosen = $input->account ?? '';

        $page = $this->accounts->page($input->page, $policy->pageSize(), $input->isAdding);

        if ($page->page !== $input->page) {
            throw new HttpResponseException($this->redirects->to($visit->fullUrlWithQuery(['page' => $page->page])));
        }

        $slot = $this->declarations->page(self::PAGE)->page->componentSlots[0];
        $selection = $chosen === ''
            ? null
            : SlotReference::forSlot('reader', $slot, $context->window)->expecting($chosen);

        return AccountsPageData::build()->shown($this->layout->of($page, $chosen, $selection))->finish();
    }
}
