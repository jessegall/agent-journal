<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Http\Resolvers\Projects\DestinationOwnerResolver;
use App\Projects\Contracts\ProjectDestination;
use Domain\Documents\Http\Requests\CreateRecordRequest;
use PhpOption\Option;

/**
 * The owner a new document goes to, a project or Global.
 */
final class DocumentOwnerResolver extends DestinationOwnerResolver
{
    public function __construct(private readonly CreateRecordRequest $request, ProjectDestination $destination)
    {
        parent::__construct($destination);
    }

    protected function chosenProject(): Option
    {
        return $this->request->chosenProject();
    }
}
