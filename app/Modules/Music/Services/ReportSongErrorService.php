<?php

namespace App\Modules\Music\Services;

use App\Modules\Music\Models\Song;
use App\Modules\Music\Models\SongSuggestion;

/**
 * A problem in a song's chord sheet reported from the public chord game. It goes to the suggestions page (no chord
 * changes, only the note) with where it was: the block, the line and the chord being asked.
 */
class ReportSongErrorService
{
    public const KINDS = ['chord' => 'Wrong chord', 'missing' => 'Missing chord', 'lyrics' => 'Wrong lyrics', 'other' => 'Something else'];

    public function execute(Song $song, array $data): SongSuggestion
    {
        $place = array_filter([
            isset($data['block']) ? trim($data['block']) : null,
            isset($data['line']) && trim($data['line']) !== '' ? '“' . trim($data['line']) . '”' : null,
            isset($data['chord']) && trim($data['chord']) !== '' ? __('chord :chord', ['chord' => trim($data['chord'])]) : null,
        ]);
        $note = trim(__('Chord game') . ' · ' . __(self::KINDS[$data['kind']]) . ($place ? ' · ' . implode(' · ', $place) : ''));
        if (trim((string) ($data['note'] ?? '')) !== '') {
            $note .= "\n" . trim($data['note']);
        }

        return $song->suggestions()->create([
            'author'  => trim((string) ($data['author'] ?? '')) ?: null,
            'note'    => $note,
            'changes' => [],
            'status'  => 'pending',
        ]);
    }
}
