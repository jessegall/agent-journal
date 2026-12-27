<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Enums\UpdateAnswer;
use Domain\Terminals\Enums\UpdateFailure;
use Domain\Terminals\Files\TerminalBundle;
use Illuminate\Container\Attributes\Scoped;

/**
 * A sign of a terminal that its driver runs, with the digest of the files it works with and how it takes newer ones.
 */
#[Scoped]
final class TerminalSignRequest extends TerminalRequest
{
    /**
     * The header a terminal sends the digest in, and gets that of the journal in.
     */
    public const string DIGEST_HEADER = 'Journal-Client-Digest';

    /**
     * The header with what the user of the machine answered: `always` or `ask`.
     */
    public const string ANSWER_HEADER = 'Journal-Updates';

    /**
     * The header with why the newer files did not come.
     */
    public const string FAILURE_HEADER = 'Journal-Update-Failure';

    /**
     * The header that says the terminal has files only a new start takes over.
     */
    public const string RESTART_HEADER = 'Journal-Needs-Restart';

    /**
     * The header that says the terminal can put the question to its user.
     */
    public const string QUESTION_HEADER = 'Journal-Shows-Updates';

    /**
     * The header that says a question of the driver to its user is no longer open in the terminal, however it ended.
     */
    public const string ENDED_ASKING_HEADER = 'Journal-Question-Ended';

    /**
     * Whether the user is done with what the driver asked, as after Escape no hook says so.
     */
    public function endsQuestion(): bool
    {
        return $this->hasHeader(self::ENDED_ASKING_HEADER);
    }

    /**
     * How the terminal stands with the files of the journal; none from one that no release installed.
     *
     * @param  TerminalBundle  $bundle
     * @return Option<TerminalUpdateData>
     */
    public function updateState(TerminalBundle $bundle): Option
    {
        if (! $this->hasHeader(self::DIGEST_HEADER)) {
            return new None();
        }

        return new Some(TerminalUpdateData::from([
            'needsUpdate' => $this->header(self::DIGEST_HEADER) !== $bundle->digest(),
            'needsRestart' => $this->hasHeader(self::RESTART_HEADER),
            'canAsk' => $this->hasHeader(self::QUESTION_HEADER),
            'answer' => UpdateAnswer::tryFrom((string) $this->header(self::ANSWER_HEADER)),
            'failure' => UpdateFailure::tryFrom((string) $this->header(self::FAILURE_HEADER)),
        ]));
    }
}
