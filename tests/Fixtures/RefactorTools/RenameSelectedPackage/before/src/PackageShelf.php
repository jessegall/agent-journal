<?php

namespace Fixture;

class PackageShelf
{
    public function open(): void {}

    public function useShelf(): void
    {
        $this->open();
    }
}
