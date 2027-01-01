<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Enums\QuestionVerdict;
use Domain\Questions\Models\Question;
use Domain\Questions\Support\ShownAddresses;
use Illuminate\Container\Container;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why a question was put, and its answer, or where one is sent while it is open.
 */
#[TypeScript]
final class QuestionAnswerData extends JournalData
{
    /**
     * @param  string  $context
     * @param  Option<string>  $answer
     * @param  Option<string>  $answeredBy  the line that says who answered
     * @param  Option<string>  $answererName  the name their picture is drawn from
     * @param  string  $answerUrl
     * @param  bool  $isOpen
     * @param  list<QuestionChoiceData>  $choices
     * @param  bool  $takesSeveral  whether more than one choice may be chosen
     * @param  list<ShownCardData>  $shows  what was made and is looked at
     * @param  bool  $isJudged  whether it is accepted or refused, in place of answered
     * @param  int  $version
     * @param  string  $versionLabel
     * @param  list<EarlierVersionCardData>  $earlier  the newest first
     */
    public function __construct(
        public readonly string $context,
        public readonly Option $answer,
        public readonly Option $answeredBy,
        public readonly Option $answererName,
        public readonly string $answerUrl,
        public readonly bool $isOpen,
        #[DataCollectionOf(QuestionChoiceData::class)]
        public readonly array $choices,
        public readonly bool $takesSeveral,
        #[DataCollectionOf(ShownCardData::class)]
        public readonly array $shows,
        public readonly bool $isJudged,
        public readonly int $version,
        public readonly string $versionLabel,
        #[DataCollectionOf(EarlierVersionCardData::class)]
        public readonly array $earlier,
    ) {}

    /**
     * Why the question was put, and its answer.
     */
    public static function fromQuestion(Question $question): self
    {
        $answererName = self::answererNameOf($question);

        $isJudged = $question->isJudged();
        $byLine = $answererName->map(self::answeredByLine(...));

        if ($isJudged) {
            $line = $question->isDenied() ? self::deniedByLine(...) : self::acceptedByLine(...);
            $byLine = $answererName->map($line);
        }

        $answer = $isJudged ? $question->reason : $question->answer;

        return new self(
            $question->context,
            $answer,
            $byLine,
            $answererName,
            ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id),
            ! $question->status->isEnded(),
            array_values([...$question->choices]),
            $question->takes_several,
            self::shownOf($question, $question->version, array_values([...$question->shows])),
            $isJudged,
            $question->version,
            self::versionLabelOf($question->version),
            self::earlierOf($question),
        );
    }

    /**
     * What one version of the question shows; a record that is gone has no address.
     *
     * @param  Question  $question
     * @param  int  $version
     * @param  list<ShownThingData>  $records
     * @return list<ShownCardData>
     */
    private static function shownOf(Question $question, int $version, array $records): array
    {
        if ($records === []) {
            return [];
        }

        $addresses = $question->readShownAddresses()->getOrCall(
            static fn (): array => Container::getInstance()->make(ShownAddresses::class)->of([$question]),
        );

        // Read once for all the versions of this question.
        $question->withShownAddresses($addresses);

        return array_map(
            static fn (ShownThingData $thing, int $position): ShownCardData => new ShownCardData(
                $thing->name,
                $thing->type,
                Option::fromArraysValue($addresses, $thing->key())->map(
                    static fn (Option $page): string => $page->getOrCall(
                        static fn (): string => route('questions.shown', [$question->id, $version, $position]),
                    ),
                ),
                $thing->width,
                $thing->height,
            ),
            $records,
            array_keys($records),
        );
    }

    /**
     * The earlier versions, the newest first.
     *
     * @param  Question  $question
     * @return list<EarlierVersionCardData>
     */
    private static function earlierOf(Question $question): array
    {
        $versions = array_values([...$question->earlier_versions]);

        if ($versions === []) {
            return [];
        }

        $answererIds = array_merge(...array_map(
            static fn (QuestionVersionData $version): array => [...$version->answeredByActorId],
            $versions,
        ));

        $names = Container::getInstance()->make(ActorNameReader::class)->namesOrGone(array_values(array_unique($answererIds)));

        return array_map(
            self::earlierCardOf(
                $question,
                ?,
                $names,
            ),
            array_reverse($versions),
        );
    }

    /**
     * One earlier version as the card shows it.
     *
     * @param  Question  $question
     * @param  QuestionVersionData  $version
     * @param  array<string, string>  $names  of who answered, by their actor id
     * @return EarlierVersionCardData
     */
    private static function earlierCardOf(
        Question $question,
        QuestionVersionData $version,
        array $names,
    ): EarlierVersionCardData {
        $label = self::versionLabelOf($version->number);

        foreach ($version->verdict as $verdict) {
            $label = __('questions.version.judged', [
                'version' => $label,
                'verdict' => $verdict->label(),
            ]);
        }

        $deniedBy = $version->answeredByActorId
            ->filter(static fn (): bool => $version->verdict->isSameAs(new Some(QuestionVerdict::Denied)))
            ->flatMap(Option::fromArraysValue($names, ?))
            ->map(self::deniedByLine(...));

        return new EarlierVersionCardData(
            $version->number,
            $label,
            self::shownOf($question, $version->number, $version->shows),
            $version->reason,
            $deniedBy,
        );
    }

    /**
     * What a version is called.
     */
    private static function versionLabelOf(int $number): string
    {
        return __('questions.version.label', ['number' => $number]);
    }

    /**
     * The line that says who accepted it.
     */
    private static function acceptedByLine(string $name): string
    {
        return __('questions.reader.accepted_by', ['name' => $name]);
    }

    /**
     * The line that says who refused it.
     */
    private static function deniedByLine(string $name): string
    {
        return __('questions.reader.denied_by', ['name' => $name]);
    }

    /**
     * The name of who answered the question; none while it has no answer or nobody was kept.
     *
     * @param  Question  $question
     * @return Option<string>
     */
    private static function answererNameOf(Question $question): Option
    {
        $read = $question->readAnswererName();

        if ($read->isDefined()) {
            return $read;
        }

        $names = Container::getInstance()->make(ActorNameReader::class);

        return $question->answered_by_actor_id->map($names->nameOrGone(...));
    }

    /**
     * The line that says who answered.
     */
    private static function answeredByLine(string $name): string
    {
        return __('questions.reader.answered_by', ['name' => $name]);
    }
}
