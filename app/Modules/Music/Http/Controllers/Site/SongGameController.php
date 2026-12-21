<?php

namespace App\Modules\Music\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Modules\Music\Enums\MusicalKey;
use App\Modules\Music\Http\Requests\ReportSongErrorRequest;
use App\Modules\Music\Models\Song;
use App\Modules\Music\Services\GetPublicSetlistService;
use App\Modules\Music\Services\ListGameSongsService;
use App\Modules\Music\Services\ReportSongErrorService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Public chord game (no login): pick a song and choose each chord when it comes. The scores stay in the browser.
 */
class SongGameController extends Controller
{
    public function index(ListGameSongsService $service): View
    {
        return view('music::site.game', ['songs' => $service->execute(), 'song' => null, 'keys' => MusicalKey::pairs()]);
    }

    public function show(Song $song): View
    {
        abort_unless(ListGameSongsService::hasChords($song), 404);

        return view('music::site.game', ['songs' => [], 'song' => GetPublicSetlistService::songPayload($song->load('versions', 'lessons')), 'keys' => MusicalKey::pairs()]);
    }

    public function report(ReportSongErrorRequest $request, Song $song, ReportSongErrorService $service): JsonResponse
    {
        $service->execute($song, $request->validated());

        return response()->json(['ok' => true]);
    }
}
