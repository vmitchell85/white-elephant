<?php

namespace App\Models;

use Database\Factories\GiftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'holder_id', 'opened_by_id', 'steal_count'])]
class Gift extends Model
{
    /** @use HasFactory<GiftFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Game, $this>
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'holder_id');
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'opened_by_id');
    }

    public function isLocked(): bool
    {
        return $this->steal_count >= Game::MAX_STEALS;
    }
}
