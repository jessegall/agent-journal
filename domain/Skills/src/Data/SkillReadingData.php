<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Data\CommandData;
use Domain\Skills\Resources\SkillResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A skill as an agent reads it, with the body of the version of its files it was given.
 */
final class SkillReadingData extends CommandData
{
    private function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $name,
        public readonly string $body,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $id, int $number, string $name, string $body): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The skill with the body the agent was given.
     */
    public static function of(SkillResource $skill, string $body): self
    {
        return self::new($skill->id, $skill->number, $skill->name, $body);
    }

    /**
     * The reading as the values a chat mark keeps of it.
     *
     * @return array{id: string, number: int, name: string, body: string}
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'name' => $this->name,
            'body' => $this->body,
        ];
    }
}
