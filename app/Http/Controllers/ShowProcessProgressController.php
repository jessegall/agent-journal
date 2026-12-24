<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Data\ProcessProgressListData;
use App\Http\Requests\ProcessProgressRequest;
use App\Http\Support\ProcessProgressReader;

/**
 * Gives an open page how far the processes on it are, as no event tells of what they print.
 */
final readonly class ShowProcessProgressController
{
    public function __construct(private ProcessProgressReader $progress) {}

    public function __invoke(ProcessProgressRequest $request): ProcessProgressListData
    {
        return ProcessProgressListData::ofProgress($this->progress->progressOf($request->processes()));
    }
}
