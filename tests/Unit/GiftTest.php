<?php

namespace Tests\Unit;

use App\Models\Game;
use App\Models\Gift;
use PHPUnit\Framework\TestCase;

class GiftTest extends TestCase
{
    public function test_a_gift_locks_on_its_third_steal_and_not_before(): void
    {
        $this->assertSame(3, Game::MAX_STEALS);
        $this->assertFalse((new Gift(['steal_count' => 0]))->isLocked());
        $this->assertFalse((new Gift(['steal_count' => 2]))->isLocked());
        $this->assertTrue((new Gift(['steal_count' => 3]))->isLocked());
        $this->assertTrue((new Gift(['steal_count' => 4]))->isLocked());
    }
}
