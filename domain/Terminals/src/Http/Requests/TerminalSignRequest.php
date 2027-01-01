<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Dto\TerminalScreen;
use Domain\Terminals\Enums\MenuHeader;
use Domain\Terminals\Enums\MenuResult;
use Domain\Terminals\Enums\UpdateAnswer;
use Domain\Terminals\Enums\UpdateFailure;
use Domain\Terminals\Enums\UpdateQuestion;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * A sign of a terminal that its driver runs, with the digest of the files it works with and how it takes newer ones.
 */
#[Scoped]
final class TerminalSignRequest extends TerminalRequest
{
    /**
     * The most characters of a screen the chat shows.
     */
    private const int SCREEN_CHARACTER_LIMIT = 600;

    /**
     * The header a terminal sends the digest in, and gets that of the journal in.
     */
    public const string DIGEST_HEADER = 'Journal-Client-Digest';

    /**
     * The header with what the user of the machine answered: `always` or `ask`.
     */
    public const string ANSWER_HEADER = 'Journal-Updates';

    /**
     * The header with the digest its user answered Update for, this once.
     */
    public const string ONCE_HEADER = 'Journal-Update-Once';

    /**
     * The header with the digest its user answered Not now for.
     */
    public const string REFUSED_HEADER = 'Journal-Update-Refused';

    /**
     * The header with why the newer files did not come.
     */
    public const string FAILURE_HEADER = 'Journal-Update-Failure';

    /**
     * The header that says a question of the driver to its user is no longer open in the terminal, however it ended.
     */
    public const string ENDED_ASKING_HEADER = 'Journal-Question-Ended';

    /**
     * The header with the text of a screen on which the driver waits before it started, which the journal answers not.
     */
    public const string SCREEN_QUESTION_HEADER = 'Journal-Screen-Question';

    /**
     * The header that says the terminal reports when it shows the question about newer files.
     */
    public const string TELLS_QUESTION_HEADER = 'Journal-Tells-Update-Question';

    /**
     * The header with what happened to that question in the terminal: `shown` or `closed`.
     */
    public const string UPDATE_QUESTION_HEADER = 'Journal-Update-Question';

    /**
     * The header that says the driver shows that its login is refused.
     */
    public const string LOGIN_REFUSED_HEADER = 'Journal-Login-Refused';

    /**
     * The header that answers it, when the agent has an account to go back to.
     */
    public const string WAY_BACK_HEADER = 'Journal-Way-Back';

    /**
     * Whether the driver shows that its login is refused.
     */
    public function showsRefusedLogin(): bool
    {
        return $this->hasHeader(self::LOGIN_REFUSED_HEADER);
    }

    /**
     * Whether the terminal reports when it shows the question about newer files.
     */
    public function tellsUpdateQuestion(): bool
    {
        return $this->hasHeader(self::TELLS_QUESTION_HEADER);
    }

    /**
     * Where the question about newer files stands now; none when the sign says nothing of it.
     *
     * @return Option<UpdateQuestion>
     */
    public function updateQuestion(): Option
    {
        return Option::fromValue($this->header(self::UPDATE_QUESTION_HEADER))
            ->map(static fn (string $event): UpdateQuestion => $event === 'shown'
                ? UpdateQuestion::Shown
                : UpdateQuestion::NotAsked);
    }

    /**
     * The text of the screen the driver waits on; none when the sign names none.
     *
     * @return Option<string>
     */
    public function screenQuestion(): Option
    {
        return Option::fromValue($this->header(self::SCREEN_QUESTION_HEADER))
            ->map(static fn (string $text): string => Str::limit($text, self::SCREEN_CHARACTER_LIMIT));
    }

    /**
     * The screen with a menu nobody knows, which a terminal sends as the body of its sign; none in any other sign.
     *
     * @return Option<TerminalScreen>
     */
    public function screen(): Option
    {
        return TerminalScreen::ofSent($this->getContent());
    }

    /**
     * The name of the menu the terminal waits for an answer to; none when it waits for none.
     *
     * @return Option<string>
     */
    public function waitingMenu(): Option
    {
        return Option::fromValue($this->header(MenuHeader::Waits->value));
    }

    /**
     * What the terminal saw after it pressed the chosen line of a menu; none when it pressed nothing.
     *
     * @return Option<MenuResult>
     */
    public function menuResult(): Option
    {
        $result = Str::after((string) $this->header(MenuHeader::Result->value), ' ');

        return Option::fromValue(MenuResult::tryFrom($result));
    }

    /**
     * The name of the menu the result is about.
     */
    public function finishedMenu(): string
    {
        return Str::before((string) $this->header(MenuHeader::Result->value), ' ');
    }

    /**
     * Whether the user is done with what the driver asked, as after Escape no hook says so.
     */
    public function endsQuestion(): bool
    {
        return $this->hasHeader(self::ENDED_ASKING_HEADER);
    }

    /**
     * Whether a release installed the terminal, which then names the files it has.
     */
    public function namesFiles(): bool
    {
        return $this->hasHeader(self::DIGEST_HEADER);
    }

    /**
     * How a terminal that names its files stands with those of the journal, by their digest.
     */
    public function updateState(string $digest): TerminalUpdateData
    {
        return TerminalUpdateData::from([
            'needsUpdate' => $this->header(self::DIGEST_HEADER) !== $digest,
            'canAsk' => $this->hasHeader(__('terminals.requests.sign.question_header')),
            'answer' => UpdateAnswer::tryFrom((string) $this->header(self::ANSWER_HEADER)),
            'failure' => UpdateFailure::tryFrom((string) $this->header(self::FAILURE_HEADER)),
            'isTakenOnce' => $this->header(self::ONCE_HEADER) === $digest,
            'isRefused' => $this->header(self::REFUSED_HEADER) === $digest,
        ]);
    }
}
