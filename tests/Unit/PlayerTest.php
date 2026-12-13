<?php

namespace Tests\Unit;

use App\Models\Player;
use PHPUnit\Framework\TestCase;

class PlayerTest extends TestCase
{
    public function test_a_player_is_labelled_with_their_number_then_their_name(): void
    {
        $this->assertSame('#7 Ann', (new Player(['name' => 'Ann', 'number' => 7]))->label());
    }
}
