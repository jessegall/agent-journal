<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Support\SpokenWords;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Rule;

/**
 * A word or a few that someone writes: as whole words, whatever their capitals.
 */
final class SaidTriggerData extends TriggerData
{
    /**
     * The most characters the words have.
     */
    public const int PHRASE_LIMIT = 80;

    /**
     * The most characters the id of who says them has.
     */
    public const int ACTOR_LIMIT = 64;

    /**
     * @param  string  $phrase
     * @param  Option<string>  $actorId  the one who has to write it; none for anyone
     * @param  Option<string>  $source  the inbox where the words must be said; none for the home
     */
    public function __construct(
        #[Trimmed]
        #[Max(self::PHRASE_LIMIT)]
        public readonly string $phrase,
        #[Max(self::ACTOR_LIMIT)]
        public readonly Option $actorId = new None(),
        #[Rule('ulid')]
        public readonly Option $source = new None(),
    ) {
        parent::__construct(TriggerType::Said);
    }

    /**
     * The words, whoever writes them.
     */
    public static function word(string $phrase): self
    {
        return new self($phrase);
    }

    /**
     * The words, only when the actor writes them.
     */
    public function by(string $actorId): self
    {
        return new self($this->phrase, new Some($actorId), $this->source);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function said(): Option
    {
        return new Some($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listLabel(array $names, array $events = []): string
    {
        return $this->actorId->map(fn (string $id): string => __('automation.page.said_by', [
            'name' => $names[$id] ?? __('automation.page.unknown_speaker'),
            'phrase' => $this->phrase,
        ]))->getOrCall(fn (): string => __('automation.page.said', ['phrase' => $this->phrase]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sourceInbox(): Option
    {
        return $this->source;
    }

    /**
     * The word a message is looked up by; none for a phrase without one.
     *
     * @return Option<string>
     */
    public function selectiveWord(): Option
    {
        return SpokenWords::of($this->phrase)->longest();
    }

    /**
     * Whether the event holds the words, from the one who has to write them.
     */
    public function isIn(EventRouteData $route, SpokenWords $body): bool
    {
        $isByOther = $this->actorId->filter(static fn (string $id): bool => $id !== $route->actorId)->isDefined();

        return ! $isByOther && $body->hold(SpokenWords::of($this->phrase));
    }
}
