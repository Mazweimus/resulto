<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentStanding extends Model
{
    use HasFactory;

    protected $fillable = [
        'tournament_id',
        'player_id',
        'rank_from',
        'rank_to',
        'points',
    ];

    protected $casts = [
        'tournament_id' => 'integer',
        'player_id' => 'integer',
        'rank_from' => 'integer',
        'rank_to' => 'integer',
        'points' => 'integer',
    ];

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /**
     * Text representation of rank, e.g. "1.", "3.", "5.–6.".
     */
    public function getRankLabelAttribute(): string
    {
        if ($this->rank_from === $this->rank_to) {
            return "{$this->rank_from}.";
        }

        return "{$this->rank_from}.–{$this->rank_to}.";
    }

    /**
     * Alias for rank_label.
     */
    public function getRankAttribute(): string
    {
        return $this->rank_label;
    }

    /**
     * Dynamický výpočet bodů na základě fáze/kola, ve kterém hráč vypadl (sdílené pozice):
     * - 1. místo (Vítěz): 10 bodů
     * - 2. místo (Poražený finalista): 9 bodů
     * - 3. místo (Vítěz zápasu o 3. místo): 8 bodů
     * - 4. místo (Poražený ze zápasu o 3. místo): 7 bodů
     * - 3.–4. místo (Sdílené semifinále bez zápasu o 3. místo): 7 bodů (všichni stejné body)
     * - 5.–8. místo (Čtvrtfinále / odpovídající kolo LB): 6 bodů (všichni stejné body)
     * - 9.–16. místo (Osmifinále / odpovídající kolo LB): 4 body (všichni stejné body)
     * - 17.–32. místo (1. kolo pavouka pro 32 / LB): 2 body (všichni stejné body)
     *
     * @param int $rankFrom
     * @param int|null $rankTo
     * @return int
     */
    public static function calculatePoints(int $rankFrom, ?int $rankTo = null): int
    {
        $rankTo = $rankTo ?? $rankFrom;

        if ($rankFrom === 1) return 10;
        if ($rankFrom === 2) return 9;

        // Semifinále: pokud byl zápas o 3. místo vyhodnocen samostatně (3. vs 4.), jinak sdílené 3.–4.
        if ($rankFrom === 3) {
            return ($rankTo === 3) ? 8 : 7;
        }
        if ($rankFrom === 4) return 7;

        // Čtvrtfinále: dělené 5.–6. (Double) nebo 5.–8. (Single) - všichni obdrží shodně 6 bodů
        if ($rankFrom >= 5 && $rankFrom <= 8) {
            return 6;
        }

        // Osmifinále: dělené 9.–12. (Double) nebo 9.–16. (Single) - všichni obdrží shodně 4 body
        if ($rankFrom >= 9 && $rankFrom <= 16) {
            return 4;
        }

        // 1. kolo pavouka 32 (dělené 17.–24. nebo 17.–32.) - všichni obdrží shodně 2 body
        if ($rankFrom >= 17 && $rankFrom <= 32) {
            return 2;
        }

        return 1;
    }
}
