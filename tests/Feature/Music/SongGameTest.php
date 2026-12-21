<?php

namespace Tests\Feature\Music;

use App\Modules\Music\Models\Song;
use App\Modules\Music\Models\SongSuggestion;

class SongGameTest extends MusicTestCase
{
    private function withSheet(Song $song, array $lines = ['[G]Se passam os [G/B]anos', '[Em]Seu nome']): Song
    {
        $song->update(['chord_sheet' => ['sections' => [['label' => 'VERSE 1', 'section' => 'VERSE_1', 'lines' => $lines]]]]);

        return $song;
    }

    public function test_the_game_lists_only_the_songs_with_chords_without_a_login(): void
    {
        $this->withSheet($this->song('Com acordes'));
        $this->withSheet($this->song('Só letra'), ['Sem acordes aqui']);
        $this->song('Sem cifra')->update(['chord_sheet' => null]);

        $this->get('/play')
            ->assertOk()
            ->assertSee('Com acordes')
            ->assertDontSee('Só letra')
            ->assertDontSee('Sem cifra');
    }

    public function test_a_song_opens_in_the_game_without_a_login(): void
    {
        $song = $this->withSheet($this->song('Cristo'));

        $this->get("/play/{$song->id}")->assertOk()->assertSee('Cristo')->assertSee('Se passam os');
        $without = $this->song('Sem cifra');
        $without->update(['chord_sheet' => null]);
        $this->get("/play/{$without->id}")->assertNotFound();
    }

    public function test_a_problem_in_the_chord_sheet_goes_to_the_suggestions(): void
    {
        $song = $this->withSheet($this->song());

        $this->postJson("/play/{$song->id}/report", [
            'kind' => 'chord', 'note' => 'É D/F#, não G/B', 'author' => 'Ana',
            'block' => 'VERSE 1', 'line' => '[G]Se passam os [G/B]anos', 'chord' => 'G/B',
        ])->assertOk();

        $suggestion = SongSuggestion::sole();
        $this->assertSame(['pending', 'Ana', []], [$suggestion->status, $suggestion->author, $suggestion->changes]);
        $this->assertStringContainsString('VERSE 1', $suggestion->note);
        $this->assertStringContainsString('G/B', $suggestion->note);
        $this->assertStringContainsString('É D/F#, não G/B', $suggestion->note);

        // the admins see it on the suggestions page
        $this->actingAs($this->admin())->get('/song-suggestions')->assertOk()->assertSee('É D/F#, não G/B');
    }

    public function test_a_report_needs_a_known_kind(): void
    {
        $song = $this->withSheet($this->song());

        $this->postJson("/play/{$song->id}/report", ['kind' => 'spam'])->assertUnprocessable();
        $this->postJson("/play/{$song->id}/report", ['note' => 'sem tipo'])->assertUnprocessable();
        $this->assertSame(0, SongSuggestion::count());
    }
}
