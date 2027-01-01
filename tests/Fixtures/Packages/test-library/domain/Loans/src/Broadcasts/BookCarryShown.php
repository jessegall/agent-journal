<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Broadcasts;

use Acme\TestLibrary\Loans\Data\BookCarryData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Live\LiveValueShown;
use Override;

/**
 * Sends the book that is on its way now to the open pages of the loans.
 */
final readonly class BookCarryShown extends LiveValueShown
{
    /**
     * What the value is about: the list of loans.
     */
    public const string SUBJECT = 'test-library.loans';

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject
     * @param  Option<BookCarryData>  $carry
     */
    public function __construct(array $viewerIds, string $subject, public Option $carry = new None())
    {
        parent::__construct($viewerIds, $subject, Option::plainValueOf($carry));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function valueName(): string
    {
        return 'bookCarry';
    }
}
