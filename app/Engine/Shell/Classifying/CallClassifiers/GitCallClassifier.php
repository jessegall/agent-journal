<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\CallClassifiers;

use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\ProgramCall;
use Override;

/**
 * Reads git's global options before its subcommand: the harmless ones are passed over, any other leaves the call
 * unknown, and the rest is classified by git's rules.
 */
final readonly class GitCallClassifier implements CallClassifier
{
    /**
     * The valued options.
     */
    private const array VALUED_OPTIONS = [
        '-C',
        '--git-dir',
        '--work-tree',
        '--namespace',
    ];

    /**
     * The flags.
     */
    private const array FLAGS = [
        '--no-pager',
        '--no-optional-locks',
        '--bare',
        '--literal-pathspecs',
        '-P',
    ];

    /**
     * The valued form.
     */
    private const string VALUED_FORM = '/^--(git-dir|work-tree|namespace)=/';

    public function __construct(private RuleCallClassifier $rules) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classifies(ProgramCall $call): bool
    {
        return $call->program === 'git';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classify(ProgramCall $call): SegmentClassification
    {
        $cursor = $call->cursor();

        while ($cursor->isAtOption()) {
            $width = $this->widthOf($cursor->text()->get());

            if ($width === 0) {
                return $call->unknown(UnresolvedReason::UnknownOption);
            }

            $cursor->advance($width);
        }

        return $this->rules->classify($call->withArguments($cursor->rest()));
    }

    /**
     * How many arguments a global option takes up with its value: two, one, or none for an option git's rules do not
     * pass over.
     */
    private function widthOf(string $option): int
    {
        if (in_array($option, self::VALUED_OPTIONS, true)) {
            return 2;
        }

        $isFlag = in_array($option, self::FLAGS, true) || preg_match(self::VALUED_FORM, $option) === 1;

        if ($isFlag) {
            return 1;
        }

        return 0;
    }
}
