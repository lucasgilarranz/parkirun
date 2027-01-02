<?php

namespace App\Support;

final class RunnerColors
{
    private const PALETTE = [
        '#15836b', '#d35834', '#4674ce', '#a15aba',
        '#a77712', '#ce507e', '#13869e', '#738232',
    ];

    /** Assign slots by account order, then return colors in leaderboard order. */
    public static function forStandings(array $players): array
    {
        $slots = collect($players)->pluck('id')->sort()->values()->flip();

        return array_map(
            fn (array $player) => self::PALETTE[$slots[$player['id']] % count(self::PALETTE)],
            $players
        );
    }
}
