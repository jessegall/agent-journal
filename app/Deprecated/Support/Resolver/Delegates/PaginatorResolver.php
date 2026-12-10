<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Delegates;

use App\Deprecated\Support\Resolver\RecordPage;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Deprecated\Support\Resolver\Delegates\ModelResolverDelegate;

/**
 * Resolves one page of the records: of the ids, a missing one refused, or of what the scope keeps in its order. The
 * page is the one the request asks for unless onPage() names another.
 *
 * @extends ModelResolverDelegate<LengthAwarePaginator<int, Model>>
 *
 * @deprecated
 */
final class PaginatorResolver extends ModelResolverDelegate
{
    private RecordPage $page;

    /**
     * This delegate, reading the given page.
     */
    public function onPage(RecordPage $page): static
    {
        return clone ($this, ['page' => $page]);
    }

    /**
     * @return LengthAwarePaginator<int, Model>
     */
    protected function resolveValue(): LengthAwarePaginator
    {
        $page = $this->pageRead();

        if ($this->isById()) {
            return $page->slice($this->requiredRecords());
        }

        return $page->read($this->query());
    }

    private function pageRead(): RecordPage
    {
        if ($this->hasSelectedPage()) {
            return $this->page;
        }

        $request = Container::getInstance()->make(Request::class);

        return RecordPage::fromRequest($request);
    }

    private function hasSelectedPage(): bool
    {
        return isset($this->page);
    }
}
