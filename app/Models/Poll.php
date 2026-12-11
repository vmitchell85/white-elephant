<?php

namespace App\Models;

use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A question the host asks the room. Guests answer on their phones; the
 * results show on the TV only while show_on_display is on.
 */
#[Fillable(['question', 'options', 'show_on_display'])]
class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'show_on_display' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Game, $this>
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * @return HasMany<PollVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    /**
     * Each answer with how many guests picked it, in the order the host wrote them.
     *
     * @return array<int, array{label: string, votes: int}>
     */
    public function results(): array
    {
        $counts = $this->votes()->selectRaw('choice, count(*) as total')->groupBy('choice')->pluck('total', 'choice');

        return collect($this->options)
            ->map(fn (string $label, int $index): array => ['label' => $label, 'votes' => (int) ($counts[$index] ?? 0)])
            ->all();
    }

    /**
     * The answer this player picked, if any.
     */
    public function choiceOf(Player $player): ?int
    {
        return $this->votes()->where('player_id', $player->id)->value('choice');
    }
}
