<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * The reasons whose names come out of CSS.
     */
    private const array CSS_REASONS = [
        LeftOutReason::Address,
        LeftOutReason::FromOutside,
        LeftOutReason::ShapeFunction,
        LeftOutReason::ShapeInSheet,
        LeftOutReason::StyleFunction,
        LeftOutReason::StyleProperty,
    ];

    /**
     * A name of CSS that is told: a short one of letters, digits and hyphens.
     */
    private const string NAME = '/\A@?[A-Za-z0-9-]{1,40}\z/';

    /**
     * An address that is told: a short host.
     */
    private const string HOST = '/\A(?=.{1,40}\z)[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\z/';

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
     * The notice for the one who published, with as many lines as fit and a count of the others.
     *
     * @param  ArtifactScreensMade  $event
     * @param  string  $reference
     * @param  int  $version
     * @param  list<ArtifactScreen>  $screens
     * @return self
     */
    public static function of(ArtifactScreensMade $event, string $reference, int $version, array $screens): self
    {
        $lines = self::linesOf($screens);

        $intro = [
            'artifact' => $event->number,
            'version' => $version,
        ];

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
     * @param  list<ArtifactScreen>  $screens
     * @return list<string>
     */
    private static function linesOf(array $screens): array
    {
        $lines = [];

        foreach ($screens as $screen) {
            foreach ($screen->reason as $reason) {
                $words = __("artifacts.prompts.reason.{$reason}");

                $lines[] = self::lineOf($screen, __('artifacts.prompts.screens.not_shown', ['reason' => $words]));
            }

            foreach (array_intersect_key((array) $screen->left_out, ['notes' => true]) as $notes) {
                foreach ($notes as $note) {
                    $names = array_slice(array_values(array_map(strval(...), $note['names'])), 0, 2);
                    $words = array_combine(array_slice(['what', 'where'], 0, count($names)), $names);
                    $reason = self::toldReason($note['reason'], $names);

                    $lines[] = self::lineOf($screen, __("artifacts.prompts.left_out.{$reason}", $words));
                }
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

        if (! in_array($found, self::CSS_REASONS, true)) {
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
     * @param  ArtifactScreen  $screen
     * @param  string  $line
     * @return string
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
