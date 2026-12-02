<?php

declare(strict_types=1);

namespace App\Skills\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\View\Skills\SkillRow;
use App\Http\View\Skills\SkillRows;

/**
 * Every skill of the catalogue as the Skills page lists it.
 *
 * @extends Resolver<list<SkillRow>>
 */
final class SkillRowsResolver extends Resolver
{
    public function __construct(private readonly SkillRows $rows) {}

    /**
     * @return list<SkillRow>
     */
    public function resolve(): array
    {
        return $this->rows->all();
    }
}
