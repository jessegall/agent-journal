<?php

namespace Fixture;

class PackageShelf
{
    public function unlock(): void {}

    public function useShelves(JournalShelf $shelf): void
    {
        $this->unlock();
        $shelf->unlock();
    }
}
