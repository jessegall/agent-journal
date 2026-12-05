<?php

declare(strict_types=1);

namespace Tests\Fixtures\RegisteredTypesChecked;

final class TabReader
{
    /**
     * @param  list<class-string>  $registered
     * @return list<string>
     */
    public function tabsOf(array $registered): array
    {
        $tabs = [];

        foreach ($registered as $tab) {
            if (! is_subclass_of($tab, Tab::class)) {
                continue;
            }

            $tabs[] = $tab;
        }

        foreach ($registered as $tab) {
            if ($tab === '') {
                continue;
            }

            $tabs[] = $tab;
        }

        foreach ($registered as $tab) {
            if (! $tab instanceof Tab) {
                continue;
            }

            $tabs[] = $tab;
        }

        return $tabs;
    }
}
