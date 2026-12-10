<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Concerns;

use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * For a create dialog's request that may carry the Project field: the rule for it and the choice it sent, if any.
 *
 * @deprecated
 */
trait ParsesSelectedProject
{
    private const string PROJECT_FIELD = 'project';

    /**
     * @return array<string, list<string>>
     */
    protected function projectRules(): array
    {
        return [self::PROJECT_FIELD => [
            'sometimes',
            'string',
            'max:64',
        ]];
    }

    /**
     * The project id, or Global, the dialog's Project field sent; none when the dialog showed no field.
     *
     * @return Option<string>
     */
    public function selectedProject(): Option
    {
        if (! $this->filled(self::PROJECT_FIELD)) {
            return None::create();
        }

        return new Some($this->string(self::PROJECT_FIELD)->toString());
    }
}
