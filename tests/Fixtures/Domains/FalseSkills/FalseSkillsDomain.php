<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\FalseSkills;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Skills\Contracts\SkillProvider;
use App\Deprecated\Domains\Domain;

/**
 * A fixture domain that declares a class of its own that is no skill.
 */
final class FalseSkillsDomain extends Domain implements SkillProvider
{
    public function description(): string
    {
        return 'A fixture domain that declares a class that is no skill.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    /**
     * @return list<class-string>
     */
    public function skills(): array
    {
        return [self::class];
    }
}
