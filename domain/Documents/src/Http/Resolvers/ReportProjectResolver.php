<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Http\Resolvers\Projects\DestinationProjectResolver;
use App\Projects\Contracts\ProjectDestination;
use Domain\Documents\Http\Requests\CreateRecordRequest;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * The project a new report goes to.
 */
#[Scoped]
final class ReportProjectResolver extends DestinationProjectResolver
{
    public function __construct(private readonly CreateRecordRequest $request, ProjectDestination $destination)
    {
        parent::__construct($destination);
    }

    protected function selectedProject(): Option
    {
        return $this->request->selectedProject();
    }
}
