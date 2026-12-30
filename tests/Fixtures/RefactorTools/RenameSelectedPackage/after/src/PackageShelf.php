<?php

namespace Fixture;

class PackageShelf
{
    public function unlock(): void {}

    public function useShelf(): void
    {
        $this->unlock();
    }
}
