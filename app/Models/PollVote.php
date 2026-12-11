<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One guest's answer to a poll. A guest has at most one vote per poll and can change it.
 */
#[Fillable(['player_id', 'choice'])]
class PollVote extends Model {}
