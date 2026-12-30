<?php

namespace Fixture;

class PackageShelf
{
    public function open(): void {}

    public function useShelves(JournalShelf $shelf): void
    {
        $this->open();
        $shelf->open();
    }
}
