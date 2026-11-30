<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Resolvers\Support;

use App\CommandRules\Enums\RequestStatus;
use App\Http\Pages\Requests\Partials\RequestTableViewData;
use App\Http\Pages\Requests\Resolvers\RequestTableInput;
use App\Models\CommandRules\CommandRequest;
use App\Processes\Data\RequestRowData;
use App\Web\Declarations\TableSlot;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Database\Eloquent\Builder;

final readonly class RequestTableReader
{
    public function __construct(private UrlGenerator $urls) {}

    public function pageFor(RequestTableInput $input, TableSlot $slot): RequestTableViewData
    {
        $base = CommandRequest::query();
        $requests = clone $base;

        if ($input->search !== null) {
            $requests->withOperation($input->search);
        }

        if ($input->status !== null) {
            $requests->withStatus($input->status);
        }

        $requests = $input->sort->apply($requests);
        $view = $this->slice($requests, $input, $slot);

        if ($view->rows === [] && $view->paging->page > 1) {
            return $this->slice($requests, $input, $slot);
        }

        return $view;
    }

    /** @param Builder<CommandRequest> $requests */
    private function slice(Builder $requests, RequestTableInput $input, TableSlot $slot): RequestTableViewData
    {
        $total = (clone $requests)->count();
        $lastPage = min($slot->maxPage, max(1, (int) ceil($total / $slot->size)));
        $page = min($input->page, $lastPage);

        $rows = (clone $requests)->forPage($page, $slot->size)->get()->map(
            fn (CommandRequest $request) => RequestRowData::fromRequest(
                $request,
                $this->urls->route('processes.command-request', ['request' => $request->id], absolute: false),
            ),
        );

        return RequestTableViewData::from([
            'filters' => $input->onPage($page),
            'paging' => ['parameter' => $slot->page, 'size' => $slot->size, 'page' => $page, 'lastPage' => $lastPage],
            'publicKeys' => ['search' => $slot->search, 'status' => $slot->status, 'sort' => $slot->sort],
            'total' => $total,
            'hasRequests' => $total > 0 || CommandRequest::query()->exists(),
            'statuses' => RequestStatus::cases(),
            'isPrivate' => $slot->isPrivate,
            'rows' => $rows->values()->all(),
        ]);
    }
}
