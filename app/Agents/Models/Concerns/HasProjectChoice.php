<?php

declare(strict_types=1);

namespace App\Agents\Models\Concerns;

use App\Agents\Data\AgentProjectChoiceData;
use App\Support\Eloquent\Accessor;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasProjectChoice
{
    /** @return Attribute<AgentProjectChoiceData, never> */
    protected function projectChoice(): Attribute
    {
        return Accessor::get(fn () => new AgentProjectChoiceData($this->project_id, $this->mode));
    }
}
