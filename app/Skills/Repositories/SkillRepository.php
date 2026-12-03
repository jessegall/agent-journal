<?php

declare(strict_types=1);

namespace App\Skills\Repositories;

use App\Skills\Contracts\SkillRepository as SkillRepositoryContract;
use App\Skills\Dtos\SkillEntry;
use App\Skills\Dtos\SkillKey;
use App\Skills\Repositories\Support\SkillCatalogue;
use Closure;

/**
 * The skill catalogue of one request, built on its first read: building it reads the stored skills, so resolving a
 * class that takes a SkillRepository never touches the database by itself.
 */
final class SkillRepository implements SkillRepositoryContract
{
    private SkillCatalogue|null $catalogue = null;

    /**
     * @param  Closure(): SkillCatalogue  $build
     */
    public function __construct(private readonly Closure $build) {}

    public function all(): array
    {
        return $this->catalogue()->all();
    }

    public function find(SkillKey $key): SkillEntry
    {
        return $this->catalogue()->find($key);
    }

    private function catalogue(): SkillCatalogue
    {
        return $this->catalogue ??= ($this->build)();
    }
}
