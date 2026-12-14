<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Http\Data\PageComponentData;
use App\Http\Screens\Contracts\ChildScreen;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An agent with one panel open beside it. Any domain adds a panel by listing its page, which extends this one, among its
 * child screens.
 */
abstract class AgentPanelPageLayout extends AgentShowPageLayout implements ChildScreen
{
    /**
     * The component that draws the panel.
     */
    abstract public static function panelComponent(): PageComponentData;

    /**
     * The page itself is the open panel.
     *
     * @return Option<class-string<self>>
     */
    #[Override]
    final protected function openPanelPage(): Option
    {
        return Some::create(static::class);
    }
}
