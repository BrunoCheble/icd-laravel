<?php

namespace App\Modules\Music\Services;

use App\Modules\Music\Models\Song;

/**
 * Songs of the public chord game: those whose chord sheet has chords, by title.
 */
class ListGameSongsService
{
    public function execute(): array
    {
        return Song::query()
            ->whereNotNull('chord_sheet')
            ->orderBy('title')
            ->orderBy('id')
            ->get(['id', 'title', 'artist', 'musical_key', 'chord_sheet'])
            ->filter(fn (Song $song) => self::hasChords($song))
            ->map(fn (Song $song) => [
                'id'     => $song->id,
                'title'  => $song->title,
                'artist' => $song->artist,
                'key'    => $song->musical_key,
            ])
            ->values()
            ->all();
    }

    /** Whether the chord sheet has at least one chord ("[G]") to play. */
    public static function hasChords(Song $song): bool
    {
        foreach ($song->chord_sheet['sections'] ?? [] as $section) {
            foreach ($section['lines'] ?? [] as $line) {
                if (is_string($line) && preg_match('/\[[A-G]/', $line)) {
                    return true;
                }
            }
        }

        return false;
    }
}
