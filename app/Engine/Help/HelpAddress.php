<?php

declare(strict_types=1);

namespace App\Engine\Help;

/**
 * Where a help page opens in the journal.
 */
final readonly class HelpAddress
{
    /**
     * The route of a page about a subject.
     */
    public const string SUBJECT_ROUTE = 'help.subjects.show';

    /**
     * The route of a page of the guide.
     */
    public const string GUIDE_ROUTE = 'help.guide.show';

    /**
     * The address of the page.
     */
    public static function of(HelpPage $page): string
    {
        if ($page->subject === HelpGuide::KEY) {
            return route(self::GUIDE_ROUTE, ['page' => $page->name]);
        }

        return route(self::SUBJECT_ROUTE, [
            'subject' => $page->subject,
            'page' => $page->name,
        ]);
    }
}
