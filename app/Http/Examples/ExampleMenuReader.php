<?php

declare(strict_types=1);

namespace App\Http\Examples;

use App\Http\AppContext\Resolvers\MenuReplyResolver;
use App\Http\Data\RecordActionsData;
use App\Http\Examples\Contracts\PageExample;
use App\Http\Menus\Data\MenuReplyData;
use App\Http\Menus\RecordMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Answers the opening of a menu in an example with what the example says of its made-up record.
 */
final readonly class ExampleMenuReader
{
    public function __construct(private Request $request) {}

    /**
     * The menu of the made-up record the opening names; one that cannot be shown for anything else.
     */
    public function replyFrom(PageExample $example): MenuReplyData
    {
        $opening = $this->request->string(MenuReplyResolver::OPENING)->toString();
        $mark = $this->request->string(MenuReplyResolver::TARGET)->toString();
        $key = Str::before($mark, '/');
        $subject = rawurldecode(Str::after($mark, '/'));

        if ($key !== RecordMenu::KEY) {
            return MenuReplyData::unavailable($opening, $key, $subject);
        }

        return $example->actionsOf(ExampleId::keyIn($subject))
            ->map(static fn (RecordActionsData $actions): MenuReplyData => MenuReplyData::ready(
                $opening,
                $key,
                $subject,
                RecordMenu::ofActions($subject, $actions),
            ))
            ->getOrCall(static fn (): MenuReplyData => MenuReplyData::unavailable($opening, $key, $subject));
    }
}
