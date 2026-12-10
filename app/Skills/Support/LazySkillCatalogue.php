<?php

declare(strict_types=1);

namespace App\Skills\Support;

use App\Skills\Contracts\SkillCatalogue as SkillCatalogueContract;
use App\Skills\Dtos\SkillEntry;
use App\Skills\Dtos\SkillKey;
use Closure;

/**
 * The skill catalogue of one request, built on its first read: building it reads the stored skills, so resolving a
 * class that takes the skill catalogue never touches the database by itself.
 *
 * @deprecated
 */
final class LazySkillCatalogue implements SkillCatalogueContract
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
