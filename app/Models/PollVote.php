<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One guest's answer to a poll: the option they picked (choice), or the
 * answer they wrote in. Once the host edits written-in answers, counts_as
 * holds the answer the host decided it counts as. A guest has at most one
 * vote per poll and can change it.
 */
#[Fillable(['player_id', 'choice', 'answer', 'counts_as'])]
class PollVote extends Model
{
    /**
     * @return BelongsTo<Player, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
