<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Dtos;

use App\Deprecated\Skills\Contracts\Skill;
use App\Deprecated\Skills\Exceptions\SkillDeclarationInvalid;
use Illuminate\Support\Str;
use Spatie\LaravelData\Dto;
use App\Deprecated\Skills\Dtos\SkillKey;

/**
 * Core, a domain or a module as a supplier of skills: its name, the root folder its resources/skills lie under, the
 * classes of the skills it declares, and whether it is first-party (Core or a package in domain/) or a module.
 *
 * @deprecated
 */
final class SkillOwner extends Dto
{
    public const string STORED = 'Stored';

    /**
     * @param  list<class-string<Skill>>  $skills
     */
    public function __construct(
        public readonly string $name,
        public readonly string $sourceRoot,
        public readonly array $skills,
        public readonly bool $isFirstParty,
    ) {}

    /**
     * The owner of the skills users store: their sections are literal, so it has no folder to read parts from.
     */
    public static function stored(): self
    {
        return new self(self::STORED, '', [], false);
    }

    /**
     * The folder its Markdown parts and assets are read from.
     */
    public function skillsFolder(): string
    {
        return $this->sourceRoot.'/resources/skills';
    }

    /**
     * The prefix a module's skill keys start with: its name in lowercase words joined by hyphens.
     */
    public function slug(): string
    {
        return Str::kebab($this->name);
    }

    /**
     * Refuses a key this owner may not declare: user- keys belong to stored skills, journal- keys to first-party
     * owners, and a module's keys start with its slug.
     *
     * @throws SkillDeclarationInvalid
     */
    public function assertKey(SkillKey $key): void
    {
        $allowed = match (true) {
            $key->isUserAuthored() => false,
            $this->isFirstParty => true,
            default => ! $key->isFirstParty() && $key->hasPrefix($this->slug()),
        };

        if (! $allowed) {
            throw SkillDeclarationInvalid::reservedKey($this->name, $key->key);
        }
    }
}
