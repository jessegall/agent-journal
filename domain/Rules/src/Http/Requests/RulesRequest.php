<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Requests;

use App\Http\Requests\Web\TargetFormRequest;

/**
 * A rule's page route: the rule read beside the list, named by its id.
 */
final class RulesRequest extends TargetFormRequest
{
    protected function targetParameter(): string
    {
        return 'rule';
    }
}
