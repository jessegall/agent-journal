<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Http\Resolvers\Projects\DestinationOwnerResolver;
use App\Projects\Contracts\ProjectDestination;
use Domain\Documents\Http\Requests\CreateRecordRequest;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * The owner a new document goes to, a project or Global.
 */
#[Scoped]
final class DocumentOwnerResolver extends DestinationOwnerResolver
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
