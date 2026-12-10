<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Dtos;

use Spatie\LaravelData\Dto;
use App\Deprecated\Skills\Dtos\SectionDraft;

/**
 * The content of one stored skill revision as submitted: name, description, sections of literal Markdown and the
 * condition in its JSON wire format, checked when the revision is saved.
 *
 * @deprecated
 */
final class SkillDraft extends Dto
{
    /**
     * The condition a draft that names none holds: every agent.
     */
    private const string EVERYONE_CONDITION = '{"type":"everyone","version":1}';

    /**
     * @param  list<SectionDraft>  $sections
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly array $sections,
        public readonly string $condition,
    ) {}

    /**
     * The draft's condition as JSON, Everyone when it names none.
     */
    public function conditionJson(): string
    {
        if ($this->hasNoCondition()) {
            return self::EVERYONE_CONDITION;
        }

        return $this->condition;
    }

    /**
     * The sha256 digest of the whole submitted content, so a retry with other content under one request id is told
     * apart.
     */
    public function digest(): string
    {
        $encodedDraft = (string) json_encode([
            $this->name,
            $this->description,
            array_map(
                fn (SectionDraft $section) => [
                    $section->key,
                    $section->heading,
                    $section->markdown,
                ],
                $this->sections,
            ),
            $this->condition,
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $encodedDraft);
    }

    private function hasNoCondition(): bool
    {
        return trim($this->condition) === '';
    }
}
