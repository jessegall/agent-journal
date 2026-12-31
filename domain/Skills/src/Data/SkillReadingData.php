<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Skills\Resources\SkillResource;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A skill as an agent reads it, with the body of the version of its files it was given.
 */
final class SkillReadingData extends CommandData
{
    /**
     * @param  string  $id
     * @param  int  $number
     * @param  string  $name
     * @param  string  $body
     * @param  Option<string>  $reason  what asked for the reading; none when nothing did
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $name,
        public readonly string $body,
        #[Hidden]
        public readonly Option $reason = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $id, int $number, string $name, string $body): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The same reading, asked for by what the reason says.
     *
     * @param  Option<string>  $reason
     * @return self
     */
    public function because(Option $reason): self
    {
        return clone ($this, ['reason' => $reason]);
    }

    /**
     * The name of the skill with why it was read, as the chat shows it.
     */
    public function shownName(): string
    {
        return $this->reason
            ->map(fn (string $reason): string => "{$this->name} · {$reason}")
            ->getOrElse($this->name);
    }

    /**
     * The skill with the body the agent was given.
     */
    public static function of(SkillResource $skill, string $body): self
    {
        return self::new($skill->id, $skill->number, $skill->name, $body);
    }
}
