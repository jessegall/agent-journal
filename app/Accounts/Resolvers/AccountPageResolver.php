<?php

declare(strict_types=1);

namespace App\Accounts\Resolvers;

use App\Accounts\AccountList;
use App\Accounts\Data\AccountListPageData;
use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\AccountsRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Redirector;

/**
 * The page of the owner's accounts the Accounts page asks for, with the sign-in form while one is being added; a page past the last sends the browser to the last one there is.
 *
 * @extends Resolver<AccountListPageData>
 */
final class AccountPageResolver extends Resolver
{
    private const int PAGE_SIZE = 25;

    public function __construct(
        private readonly AccountList $list,
        private readonly AccountsRequest $request,
        private readonly Redirector $redirects,
    ) {}

    public function resolve(): AccountListPageData
    {
        $asked = $this->request->page();
        $page = $this->list->page($asked, self::PAGE_SIZE, $this->request->isAdding());

        if ($page->page !== $asked) {
            throw new HttpResponseException(
                $this->redirects->to($this->request->fullUrlWithQuery(['page' => $page->page])),
            );
        }

        return $page;
    }
}
