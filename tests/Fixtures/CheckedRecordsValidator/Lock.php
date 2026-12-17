<?php

declare(strict_types=1);

namespace Tests\Fixtures\CheckedRecordsValidator;

use Illuminate\Database\Eloquent\Model;

final class Lock extends Model
{
    public static function create(array $heldLocks, LockData $data): self
    {
        self::assertNoneHeld($heldLocks);

        $lock = new self();

        $lock->save();

        return $lock;
    }

    public static function createFor(array $folders, LockData $data): self
    {
        $lock = new self();

        $lock->folders = $folders;
        $lock->save();

        return $lock;
    }

    public function extend(array $others): void
    {
        if ($others !== []) {
            return;
        }

        $this->save();
    }

    /**
     * @param  array<string, LockData>  $reports
     */
    public function release(array $reports): void
    {
        $this->assertReported($reports);

        $this->save();
    }

    public function addKeys(array $keys): void
    {
        foreach ($keys as $key) {
            $this->keys()->attach($key);
        }

        $this->save();
    }

    private static function assertNoneHeld(array $heldLocks): void
    {
    }

    private function assertReported(array $reports): void
    {
    }
}
