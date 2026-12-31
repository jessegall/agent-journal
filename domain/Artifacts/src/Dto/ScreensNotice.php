<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Still\LeftOutReason;
use Domain\Core\Agents\Contracts\AgentNotice;
use Override;

/**
 * The notice of what the screens of a version do not show.
 */
final class ScreensNotice extends JournalDto implements AgentNotice
{
    private const int LENGTH_LIMIT = 240;

    /**
     * A name of CSS that is told: a short one of letters, digits and hyphens.
     */
    private const string NAME = '/\A@?[A-Za-z0-9-]{1,40}\z/';

    /**
     * An address that is told: a short host.
     */
    private const string HOST = '/\A(?=.{1,40}\z)[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\z/';

    /**
     * Ids that are told: short ones of letters, digits, points, hyphens and underscores.
     */
    private const string IDS = '/\A[A-Za-z0-9_.-]{1,40}(, [A-Za-z0-9_.-]{1,40})*\z/';

    /**
     * The room kept for the line that counts what did not fit.
     */
    private const int MORE_LENGTH = 20;

    private function __construct(
        public readonly string $agentActorId,
        public readonly string $reference,
        public readonly string $line,
    ) {}

    /**
     * The notice for the one who published: every screen that is not shown, with what is only left out counted; without
     * one, as many lines of what is left out as fit and a count of the others.
     *
     * @param  ArtifactScreensMade  $event
     * @param  string  $reference
     * @param  int  $version
     * @param  list<ArtifactScreen>  $screens
     * @return self
     */
    public static function of(ArtifactScreensMade $event, string $reference, int $version, array $screens): self
    {
        $broken = self::brokenTextOf($screens);
        $lines = self::linesOf($screens);

        $intro = [
            'artifact' => $event->number,
            'version' => $version,
        ];

        foreach ($broken as $text) {
            $parts = [__('artifacts.prompts.screens.not_shown', ['screens' => $text])];

            if ($lines !== []) {
                $parts[] = __('artifacts.prompts.screens.also_left_out', ['count' => count($lines)]);
            }

            $intro['lines'] = implode(' ', $parts);

            return new self($event->publisherId, $reference, __('artifacts.prompts.screens.left_out', $intro));
        }

        $room = self::LENGTH_LIMIT - self::MORE_LENGTH - mb_strlen(__('artifacts.prompts.screens.left_out', $intro));
        $fitting = [];

        foreach ($lines as $line) {
            $room -= mb_strlen($line) + 1;

            if ($room < 0) {
                break;
            }

            $fitting[] = $line;
        }

        $more = count($lines) - count($fitting);

        if ($more > 0) {
            $fitting[] = __('artifacts.prompts.screens.more', ['count' => $more]);
        }

        $intro['lines'] = implode(' ', $fitting);

        return new self($event->publisherId, $reference, trim(__('artifacts.prompts.screens.left_out', $intro)));
    }

    /**
     * The screens that are not shown with their reason, those with one reason together, such as "a, b (it draws too
     * much)"; none when every screen is shown.
     *
     * @param  list<ArtifactScreen>  $screens
     * @return Option<string>
     */
    public static function brokenTextOf(array $screens): Option
    {
        $names = [];

        foreach ($screens as $screen) {
            foreach (self::reasonOf($screen) as $reason) {
                $names[$reason][] = $screen->name;
            }
        }

        if ($names === []) {
            return new None();
        }

        $groups = array_map(self::groupOf(...), array_keys($names), $names);

        return new Some(implode('; ', $groups));
    }

    /**
     * @param  string  $reason
     * @param  list<string>  $names
     * @return string
     */
    private static function groupOf(string $reason, array $names): string
    {
        return __('artifacts.prompts.screens.group', [
            'screens' => implode(', ', $names),
            'reason' => $reason,
        ]);
    }

    /**
     * Why the screen is not shown, naming the ids of a circle when they are safe to show; none for a shown screen.
     *
     * @param  ArtifactScreen  $screen
     * @return Option<string>
     */
    public static function reasonOf(ArtifactScreen $screen): Option
    {
        foreach ($screen->reason as $reason) {
            foreach ($screen->leftOutNotes() as $note) {
                $ids = implode(', ', $note->names);

                if ($note->reason->is(LeftOutReason::Circle) && preg_match(self::IDS, $ids) === 1) {
                    return new Some(__('artifacts.prompts.reason.circle', ['ids' => $ids]));
                }
            }

            return new Some(__("artifacts.prompts.reason.{$reason}"));
        }

        return new None();
    }

    /**
     * @param  list<ArtifactScreen>  $screens
     * @return list<string>
     */
    private static function linesOf(array $screens): array
    {
        $lines = [];

        foreach ($screens as $screen) {
            foreach ($screen->leftOutNotes() as $note) {
                if ($note->reason->is(LeftOutReason::Circle)) {
                    continue;
                }

                $names = array_slice($note->names, 0, 2);
                $words = array_combine(array_slice(['what', 'where'], 0, count($names)), $names);
                $reason = self::toldReason($note->reason->value, $names);

                $lines[] = self::lineOf($screen, __("artifacts.prompts.left_out.{$reason}", $words));
            }
        }

        return array_values(array_unique($lines));
    }

    /**
     * The reason to show: that of unreadable CSS when a name out of the CSS is not safe to show.
     *
     * @param  string  $reason
     * @param  list<string>  $names
     * @return string
     */
    private static function toldReason(string $reason, array $names): string
    {
        $found = LeftOutReason::from($reason);

        if (! $found->isNamedByCss()) {
            return $reason;
        }

        $pattern = $found === LeftOutReason::Address ? self::HOST : self::NAME;
        $isTold = array_all($names, static fn (string $name): bool => preg_match($pattern, $name) === 1);

        if ($isTold) {
            return $reason;
        }

        return LeftOutReason::StyleUnreadable->value;
    }

    /**
     * The line about one screen, named.
     */
    private static function lineOf(ArtifactScreen $screen, string $line): string
    {
        return __('artifacts.prompts.screens.line', [
            'screen' => $screen->name,
            'line' => $line,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorId(): string
    {
        return $this->agentActorId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return $this->reference;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return $this->line;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writerIds(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageInboxId(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageVersion(): Option
    {
        return new None();
    }
}
