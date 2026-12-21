<x-app-layout>
    <x-slot name="header">
        @include('music::songs.partials.switcher', ['song' => $data['song'], 'current' => 'practice', 'label' => __('Practice'), 'suffix' => $data['setlist']['title'] ?? null])
    </x-slot>

    <script src="{{ asset('js/chord-transposer.js') }}?v={{ filemtime(public_path('js/chord-transposer.js')) }}"></script>
    <script src="{{ asset('js/chord-lines.js') }}?v={{ filemtime(public_path('js/chord-lines.js')) }}"></script>

    <style>
        [x-cloak] { display: none !important; }
        .practice {
            --surface: #ffffff; --surface-2: #f3f4f6; --border: #d1d5db; --text: #111827; --muted: #6b7280;
            --accent: var(--brand); --accent-text: #ffffff; --accent-soft: var(--brand-soft); --chord: #111827;
            color: var(--text);
        }

        .counter-button { border: 0; background: none; padding: .35rem .25rem; border-radius: .375rem; cursor: pointer; text-decoration: underline dotted; text-underline-offset: .25em; }
        .counter-button:hover { background: var(--bg-f3f4f6); color: var(--brand-text); }
        .song-pick { display: grid; gap: .25rem; }
        .song-pick-item { display: flex; align-items: center; gap: .6rem; padding: .55rem .6rem; border-radius: .5rem; color: var(--tx-111827); text-decoration: none; }
        .song-pick-item:hover { background: var(--bg-f3f4f6); }
        .song-pick-item.is-current { background: var(--brand-soft); box-shadow: inset 3px 0 0 var(--brand); }
        .song-pick-number { min-width: 1.5rem; font-size: .8rem; font-weight: 700; color: var(--tx-9ca3af); text-align: right; font-variant-numeric: tabular-nums; }
        .song-pick-title { flex: 1; min-width: 0; font-weight: 600; font-size: .9rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .song-pick-title small { display: block; font-weight: 400; color: var(--tx-6b7280); overflow: hidden; text-overflow: ellipsis; }
        .song-pick-key { padding: .1rem .5rem; border: 1px solid var(--brand-200); border-radius: 999px; font-size: .75rem; font-weight: 700; color: var(--brand-text); }
        .counter { white-space: nowrap; font-weight: 700; font-variant-numeric: tabular-nums; font-size: .85rem; color: var(--muted); min-width: 2.4rem; text-align: center; }
        /* Phones: the toolbar has room (songs are picked from the counter), so it is not squeezed */
        @media (max-width: 639px) {
            .practice .ws-toolbar { gap: .5rem; }
            .practice .ws-toolbar .ws-btn { min-width: 38px; min-height: 38px; }
            .practice .ws-toolbar .ws-seg button { min-height: 38px; padding: 0 .7rem; }
        }
        /* Small phones: play without its time and a little less room between buttons */
        @media (max-width: 379px) {
            .practice .ws-toolbar { gap: .35rem; }
            .practice .ws-toolbar .ws-seg button { padding: 0 .55rem; }
            .practice .ws-play .ws-time { display: none; }
        }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: .4rem;
            min-height: 38px; padding: .35rem .75rem; border-radius: .5rem; box-sizing: border-box;
            border: 1px solid var(--border); background: var(--surface-2); color: var(--text);
            font-weight: 600; font-size: .9rem; cursor: pointer; user-select: none; text-decoration: none;
        }
        .btn:hover { filter: brightness(1.1); }
        .btn.is-disabled { opacity: .35; pointer-events: none; }
        .btn.is-active { border-color: var(--accent); color: var(--accent); }
        .percent { display: inline-flex; align-items: center; gap: .4rem; font-size: .85rem; color: var(--muted); }
        .percent input { width: 7rem; accent-color: var(--accent); }
        .percent strong { min-width: 2.6rem; color: var(--text); font-variant-numeric: tabular-nums; }

        .stage { width: 100%; max-width: 60rem; padding: .7rem 0 4rem; box-sizing: border-box; }
        .key-select { width: auto; min-height: 36px; padding: .2rem 2rem .2rem .6rem; border: 1px solid var(--accent); border-radius: 999px; color: var(--accent); font-weight: 700; font-size: .9rem; background-color: var(--bg-fff); }
        .song-head { display: flex; align-items: baseline; flex-wrap: wrap; gap: .5rem; }
        .song-title { margin: 0; font-size: clamp(1.15rem, 3.4vw, 1.6rem); line-height: 1.15; }
        .meta { margin: .15rem 0 0; color: var(--muted); font-size: .9rem; }
        .hint { margin: .5rem 0 0; font-size: .82rem; color: var(--muted); }

        .section { margin-top: 1rem; padding: .35rem .5rem .5rem; border-radius: .5rem; border-left: 3px solid transparent; scroll-margin-top: 9rem; }
        .section.is-current { background: var(--accent-soft); border-left-color: var(--accent); }
        .section-head { display: flex; align-items: center; gap: .5rem; }
        .loop-btn { width: 30px; height: 30px; border-radius: 999px; border: 1px solid var(--border); background: var(--surface); color: var(--muted); font-size: .75rem; cursor: pointer; }
        .loop-btn.is-active { border-color: var(--accent); background: var(--accent); color: var(--accent-text); }
        .score { font-size: .85rem; color: var(--muted); }
        .score strong { color: var(--text); }
        .section-label { display: inline-flex; gap: .5rem; align-items: baseline; font-size: .78rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--accent); background: none; border: 0; padding: 0; cursor: default; }
        .section-label.can-seek { cursor: pointer; }
        .section-label small { font-weight: 500; letter-spacing: 0; color: var(--muted); }

        /* Chord sheet: each chord over the lyric it starts on */
        .sheet-line { display: flex; flex-wrap: wrap; align-items: flex-start; margin-top: .45rem; font-size: calc(1.02rem * var(--scale, 1)); line-height: 1.35; }
        .sheet-comment { margin-top: .4rem; font-size: .85rem; font-style: italic; color: var(--muted); }
        .seg { display: inline-flex; flex-direction: column; }
        .seg-space { height: 1.35em; }
        .seg-text { min-height: 1.35em; white-space: pre; }
        /* Lines with chords only (intro, riffs) have no lyric row. */
        .sheet-line.only-chords .seg-text { display: none; }
        .sheet-line.only-chords .seg { padding-right: .4em; }

        /* Chord map: the bars of each block, the chord (or "/" while it goes on) on each beat */
        .practice { --type-intro: #0369a1; --type-verse: #047857; --type-prechorus: #b45309; --type-chorus: #be123c; --type-bridge: #6d28d9; --type-instrumental: #4338ca; --type-ending: #475569; --type-other: #374151; }
        .map-anchor { margin-top: .15rem; font-size: calc(.95rem * var(--scale, 1)); font-style: italic; color: var(--muted); }
        .pbars { display: grid; grid-template-columns: repeat(auto-fill, minmax(12.5rem, 1fr)); gap: .35rem; margin-top: .4rem; }
        @media (max-width: 639px) { .pbars { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .pbar { display: flex; align-items: center; gap: .15rem; min-height: 2.6rem; padding: .3rem .4rem; border: 1px solid var(--bd-e5e7eb); border-top: 3px solid var(--type-color, var(--bd-d1d5db)); border-radius: .5rem; background: var(--bg-fff); font-size: calc(1rem * var(--scale, 1)); }
        @media (max-width: 639px) { .pbar { padding: .3rem; font-size: calc(.9rem * var(--scale, 1)); } }
        .pbeat { flex: 1 0 auto; display: flex; align-items: baseline; gap: .1rem; min-width: .9em; }
        .pbeat .chord { min-width: 1.6em; padding-right: .1em; white-space: nowrap; }
        .pbeat .chord.is-and { font-size: .8em; }
        .pcont { color: var(--tx-c4c8cf); font-weight: 600; }

        /* A chord; hidden ones keep their width and show a "?" */
        .chord { position: relative; align-self: flex-start; display: inline-block; min-width: 1.5em; padding-right: .35em; font-weight: 700; color: var(--chord); cursor: default; }
        .chord-mask { display: none; }
        .chord.was-hidden { cursor: pointer; }
        .chord.is-hidden .chord-name { visibility: hidden; }
        .chord.is-hidden .chord-mask {
            display: flex; position: absolute; inset: 0 .2em 0 0; align-items: center; justify-content: center;
            border: 1px dashed var(--accent); border-radius: .3rem; background: var(--accent-soft); color: var(--accent); font-size: .85em;
        }
        .chord.is-passing:not(.is-hidden) .chord-name { text-decoration: underline dotted; text-decoration-thickness: 2px; text-underline-offset: .22em; }
        .chord.was-hidden:not(.is-hidden) .chord-name { text-decoration: underline dotted var(--accent); text-underline-offset: .2em; }
        /* Test mode: answers in green / red (showing the right chord); the chord being asked is outlined. */
        .chord.is-right .chord-name { color: var(--tx-15803d); text-decoration: none; }
        .chord.is-wrong .chord-name { color: var(--tx-dc2626); text-decoration: line-through dotted #dc2626; }
        .chord.is-asking .chord-mask { background: var(--accent); color: var(--accent-text); border-style: solid; }
        /* The chord being played (MP3 or video); a hidden one stays hidden, only its "?" is lit. */
        .chord.is-playing .chord-name { margin: 0 -.2em; padding: 0 .2em; border-radius: .25rem; background: var(--accent); color: var(--accent-text); }
        .chord.is-playing .chord-mask { background: var(--accent); color: var(--accent-text); border-style: solid; }
        .is-test .chord.is-hidden .chord-mask { cursor: pointer; }
        @media (hover: hover) {
            .practice:not(.is-test) .chord.is-hidden:hover .chord-name { visibility: visible; }
            .practice:not(.is-test) .chord.is-hidden:hover .chord-mask { display: none; }
        }

        /* Test panel: question with 4 options, or the result at the end */
        .test-panel { position: fixed; z-index: 45; left: 0; right: 0; bottom: 0; padding: .8rem max(1rem, env(safe-area-inset-left)) max(.8rem, env(safe-area-inset-bottom)); background: var(--surface); border-top: 1px solid var(--border); box-shadow: 0 -8px 24px rgba(0, 0, 0, .12); }
        .test-panel-inner { max-width: 40rem; margin: 0 auto; }
        .test-title { display: flex; justify-content: space-between; align-items: center; gap: .5rem; font-weight: 700; }
        .test-options { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .5rem; margin-top: .6rem; }
        .test-option { min-height: 48px; border: 1px solid var(--border); border-radius: .5rem; background: var(--surface-2); color: var(--text); font-size: 1.15rem; font-weight: 700; cursor: pointer; }
        .test-option:hover { border-color: var(--accent); }
        .test-option small { display: block; font-size: .65rem; font-weight: 500; color: var(--muted); }
        .test-wrong { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .5rem; }
        .test-wrong span { padding: .1rem .5rem; border-radius: 999px; background: var(--bg-fee2e2); color: var(--tx-b91c1c); font-size: .8rem; font-weight: 700; }
        .test-actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .7rem; }

        .empty { margin-top: 2rem; text-align: center; color: var(--muted); }
    </style>

    @include('music::songs.partials.workspace')

    <div class="ws-page">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="ws-card bg-white shadow sm:rounded-lg">
                @include('music::songs.partials.tabs', ['song' => $data['song']['id'], 'current' => 'practice'])
                @php
                    $song = $data['song'];
                    // Practicing a setlist: its songs and page; otherwise the song list.
                    $setlist = $data['setlist'];
                    $practiceUrl = fn (array $item) => $setlist
                        ? route('setlists.practice', [$setlist['id'], $item['id']])
                        : route('songs.practice', $item['id']);
                @endphp
                <div class="practice" :class="{ 'is-test': settings.mode === 'test' }" x-data="practicePage(@js($data))" @keydown.window="onKey($event)" :style="`--scale: ${settings.scale}`">
                    {{-- Toolbar: songs, mode, view, player, options --}}
                    <div class="ws-toolbar">
                        <a class="ws-btn ws-desktop" href="{{ $setlist ? route('setlists.index', ['open' => $setlist['id']]) : route('songs.index') }}" title="{{ __('Back') }}" aria-label="{{ __('Back') }}"><i class="fa-solid fa-arrow-left"></i></a>
                        <button type="button" class="counter counter-button" @click="songsOpen = true; songSearch = ''; $nextTick(() => $refs.songSearch?.focus())"
                            title="{{ __('Choose the song') }}" aria-label="{{ __('Choose the song') }}">{{ $data['position'] }}/{{ $data['total'] }}</button>
                        <span class="ws-seg" role="group" aria-label="{{ __('Mode') }}">
                            <button type="button" :class="{ 'is-active': settings.mode === 'practice' }" @click="setMode('practice')" title="{{ __('Practice') }}"><i class="fa-solid fa-eye"></i><span class="ws-label"> {{ __('Practice') }}</span></button>
                            <button type="button" :class="{ 'is-active': settings.mode === 'test' }" @click="setMode('test')" title="{{ __('Test') }}"><i class="fa-solid fa-circle-question"></i><span class="ws-label"> {{ __('Test') }}</span></button>
                        </span>
                        {{-- The public chord game of this song, in the key chosen here --}}
                        <a class="ws-btn" x-show="hasSheet" :href="`{{ route('site.game.show', $song['id']) }}?key=${encodeURIComponent(key)}`" title="{{ __('Chord game') }}"><i class="fa-solid fa-gamepad"></i><span class="ws-label"> {{ __('Game') }}</span></a>
                        <span class="ws-seg" x-show="hasSheet && hasMap" role="group" aria-label="{{ __('View') }}">
                            <button type="button" :class="{ 'is-active': view === 'sheet' }" @click="setView('sheet')" title="{{ __('Chord sheet') }}"><i class="fa-solid fa-align-left"></i><span class="ws-label"> {{ __('Chord sheet') }}</span></button>
                            <button type="button" :class="{ 'is-active': view === 'map' }" @click="setView('map')" title="{{ __('Map') }}"><i class="fa-solid fa-table-cells"></i><span class="ws-label"> {{ __('Map') }}</span></button>
                        </span>
                        <span class="ws-spacer"></span>
                        <span class="ws-note ws-desktop" x-show="settings.mode === 'practice'" :title="`${settings.percent}%`"><i class="fa-solid fa-eye-slash"></i> <span x-text="`${hiddenCount}/${total}`"></span></span>
                        <span class="ws-note ws-desktop" x-show="settings.mode === 'test'">{{ __('Right') }}: <strong x-text="`${rightCount}/${answeredCount}`"></strong> · {{ __('Left') }}: <strong x-text="hiddenCount - answeredCount"></strong></span>
                        <button type="button" class="ws-btn is-active" x-show="loop !== null" @click="loop = null" :title="@js(__('Stop repeating'))">
                            <i class="fa-solid fa-repeat"></i><span class="ws-label" x-text="loop !== null ? sections[loop]?.label : ''"></span><i class="fa-solid fa-xmark"></i>
                        </button>
                        @include('music::songs.partials.play-button', ['toggle' => 'togglePlay()', 'time' => 'formatTime(time)', 'show' => 'hasPlayer'])
                        <button type="button" class="ws-btn" :class="{ 'is-active': optionsOpen }" @click="optionsOpen = !optionsOpen" title="{{ __('Options') }}" aria-label="{{ __('Options') }}"><i class="fa-solid fa-gear"></i></button>
                    </div>
                    {{-- Phones: the test score under the toolbar --}}
                    <p class="ws-note" x-show="settings.mode === 'test' && hiddenCount === 0" x-cloak style="padding-top: .35rem; white-space: normal;">
                        <i class="fa-solid fa-circle-info"></i> {{ __('No chord is hidden: choose how many to hide in the options (gear) to start the test.') }}
                    </p>
                    <p class="ws-note ws-mobile" x-show="settings.mode === 'test' && hiddenCount > 0" style="padding-top: .35rem;">
                        {{ __('Right') }}: <strong x-text="`${rightCount}/${answeredCount}`"></strong> · {{ __('Left') }}: <strong x-text="hiddenCount - answeredCount"></strong>
                    </p>

                    {{-- Songs of the setlist (or all songs): a tap opens one --}}
                    <x-song-options :title="$setlist ? $setlist['title'] : __('Songs')" open="songsOpen">
                        @if (count($data['songs']) > 8)
                            <input type="search" x-ref="songSearch" x-model="songSearch" placeholder="{{ __('Title or artist') }}"
                                class="mb-2 w-full border-gray-300 rounded-md shadow-sm text-sm">
                        @endif
                        <div class="song-pick">
                            @foreach ($data['songs'] as $index => $item)
                                <a href="{{ $practiceUrl($item) }}" @class(['song-pick-item', 'is-current' => $item['id'] === $song['id']])
                                    x-show="!songSearch || @js(mb_strtolower($item['title'] . ' ' . $item['artist'])).includes(songSearch.toLowerCase())">
                                    <span class="song-pick-number">{{ $index + 1 }}</span>
                                    <span class="song-pick-title">{{ $item['title'] }}<small>{{ $item['artist'] }}</small></span>
                                    @if ($item['key'])<span class="song-pick-key">{{ $item['key'] }}</span>@endif
                                </a>
                            @endforeach
                        </div>
                    </x-song-options>

                    <x-song-options>
                        <div class="ws-panel-section">
                            <div class="ws-panel-label"><i class="fa-solid fa-eye-slash"></i> {{ __('Hidden chords') }}: <span x-text="`${hiddenCount}/${total}`"></span></div>
                            <div class="ws-panel-row">
                                <span class="ws-seg" role="group" aria-label="{{ __('Difficulty') }}">
                                    <template x-for="level in levels" :key="level.percent">
                                        <button type="button" :class="{ 'is-active': settings.percent === level.percent }" @click="setPercent(level.percent)" x-text="level.label"></button>
                                    </template>
                                </span>
                                <label class="percent">
                                    <input type="range" min="0" max="100" step="5" :value="settings.percent" @input="setPercent(Number($event.target.value))" aria-label="{{ __('Hidden chords') }}">
                                    <strong x-text="`${settings.percent}%`"></strong>
                                </label>
                            </div>
                            <div class="ws-panel-row mt-2" x-show="hiddenCount > 0">
                                <button type="button" class="ws-btn" @click="shuffle()" title="{{ __('Hide other chords') }}"><i class="fa-solid fa-shuffle"></i> {{ __('Shuffle') }}</button>
                                <button type="button" class="ws-btn" :class="{ 'is-active': showAll }" @click="toggleShowAll()" x-show="settings.mode === 'practice'">
                                    <i class="fa-solid" :class="showAll ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    <span x-text="showAll ? @js(__('Hide again')) : @js(__('Show all'))"></span>
                                </button>
                            </div>
                        </div>
                        <div class="ws-panel-section" x-show="hasPassing">
                            <div class="ws-panel-label"><i class="fa-solid fa-water"></i> {{ __('Passing chords') }}</div>
                            <span class="ws-seg" role="group" aria-label="{{ __('Passing chords') }}">
                                <button type="button" :class="{ 'is-active': settings.passing !== 'hide' }" @click="setPassing('show')">{{ __('Show') }}</button>
                                <button type="button" :class="{ 'is-active': settings.passing === 'hide' }" @click="setPassing('hide')">{{ __('Hide') }}</button>
                            </span>
                        </div>
                        <div class="ws-panel-section" x-show="hasPlayer">
                            <div class="ws-panel-label"><i class="fa-solid fa-i-cursor"></i> {{ __('Cursor') }}</div>
                            <span class="ws-seg" role="group" aria-label="{{ __('Cursor') }}">
                                <button type="button" :class="{ 'is-active': showCursor }" @click="setCursor('show')">{{ __('Show') }}</button>
                                <button type="button" :class="{ 'is-active': !showCursor }" @click="setCursor('hide')">{{ __('Hide') }}</button>
                            </span>
                            <p class="ws-panel-help mt-2">{{ __('The place being played, lit and followed on the screen. Hide it when the recording does not match the bars.') }}</p>
                        </div>
                        <div class="ws-panel-section">
                            <div class="ws-panel-label"><i class="fa-solid fa-text-height"></i> {{ __('Font size') }}</div>
                            <div class="ws-panel-row">
                                <button type="button" class="ws-btn" @click="zoom(-1)" aria-label="{{ __('Smaller') }}">A−</button>
                                <span class="ws-note" x-text="`${Math.round(settings.scale * 100)}%`"></span>
                                <button type="button" class="ws-btn" @click="zoom(1)" aria-label="{{ __('Larger') }}">A+</button>
                            </div>
                        </div>
                        @include('music::songs.partials.video-options')
                        <div class="ws-panel-section">
                            <div class="ws-panel-label"><i class="fa-solid fa-circle-info"></i> {{ __('How it works') }}</div>
                            <p class="ws-panel-help" x-show="settings.mode === 'practice'">{{ __('Each "?" is a hidden chord: hover it (or tap it on the phone) to see it.') }}</p>
                            <p class="ws-panel-help" x-show="settings.mode === 'test'">{{ __('Tap a "?" and choose the chord (keys 1 to 4 also answer).') }}</p>
                        </div>
                    </x-song-options>

                    <main class="stage">
                        <div class="song-head">
                            <h1 class="song-title ws-desktop">{{ $song['title'] }}</h1>
                            <select class="key-select" x-model="key" aria-label="{{ __('Key') }}" title="{{ __('Change key') }}">
                                <template x-for="option in keyOptions" :key="option">
                                    <option :value="option" x-text="keyLabel(option)" :selected="option === key"></option>
                                </template>
                            </select>
                        </div>
                        <p class="meta">
                            {{ $song['artist'] }}
                            @if ($data['setlist'] && $song['setlist_key'])
                                · {{ $song['minister_name'] ? __('Key of :minister', ['minister' => $song['minister_name']]) : __('Setlist key') }}: <strong>{{ $song['setlist_key'] }}</strong>
                            @endif
                        </p>
                        <p class="hint ws-desktop" x-show="settings.mode === 'practice'">{{ __('Each "?" is a hidden chord: hover it (or tap it on the phone) to see it.') }}</p>
                        <p class="hint ws-desktop" x-show="settings.mode === 'test'" x-cloak>{{ __('Tap a "?" and choose the chord (keys 1 to 4 also answer).') }}</p>

                        <template x-for="(section, s) in sections" :key="`${view}-${s}`">
                            <section class="section" :class="{ 'is-current': showCursor && s === currentIndex }" :data-section="s">
                                <div class="section-head">
                                    <button type="button" class="section-label" :class="{ 'can-seek': canSeek(section) }" @click="seekTo(section)">
                                        <span x-text="section.label"></span><small x-show="section.start !== null" x-text="formatTime(section.start)"></small>
                                    </button>
                                    <button type="button" class="loop-btn" x-show="canSeek(section)" :class="{ 'is-active': loop === s }" @click="toggleLoop(s)"
                                        :title="loop === s ? @js(__('Stop repeating')) : @js(__('Repeat this block'))"><i class="fa-solid fa-repeat"></i></button>
                                </div>

                                <template x-if="view === 'sheet'">
                                    <div>
                                        <template x-for="(line, l) in section.lines" :key="l">
                                            <div x-show="!line.empty" :class="line.comment !== undefined ? 'sheet-comment' : ('sheet-line' + (line.onlyChords ? ' only-chords' : ''))">
                                                <span x-show="line.comment !== undefined" x-text="line.comment"></span>
                                                <template x-for="(unit, u) in (line.units || [])" :key="u">
                                                    <span class="seg">
                                                        <template x-if="unit.g !== null && !hidesPassing(unit.g)">
                                                            <span class="chord" :data-g="unit.g" :class="chordClasses(unit.g)" @click="pick(unit.g)" :title="answers[unit.g] && !answers[unit.g].right ? @js(__('Your answer')) + ': ' + answers[unit.g].chosen : ''">
                                                                <span class="chord-name" x-text="chordName(unit.chord)"></span><span class="chord-mask">?</span>
                                                            </span>
                                                        </template>
                                                        <span class="seg-space" x-show="unit.g === null || hidesPassing(unit.g)"></span>
                                                        <span class="seg-text" x-text="unit.text"></span>
                                                    </span>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="view === 'map'">
                                    <div>
                                        <div class="map-anchor" x-show="section.anchor" x-text="section.anchor"></div>
                                        <div class="pbars" :style="`--type-color: var(--type-${section.type})`">
                                            <template x-for="(bar, bi) in section.bars" :key="bi">
                                                <div class="pbar">
                                                    <template x-for="(beat, i) in bar" :key="i">
                                                        <span class="pbeat">
                                                            <template x-if="beat.item && !hidesPassing(beat.item.g)">
                                                                <span class="chord" :data-g="beat.item.g" :class="chordClasses(beat.item.g)" @click="pick(beat.item.g)"><span class="chord-name" x-text="chordName(beat.item.chord)"></span><span class="chord-mask">?</span></span>
                                                            </template>
                                                            <span class="pcont" x-show="!beat.item || hidesPassing(beat.item.g)" x-text="beat.empty ? '–' : '/'"></span>
                                                            <template x-if="beat.and && !hidesPassing(beat.and.g)">
                                                                <span class="chord is-and" :data-g="beat.and.g" :class="chordClasses(beat.and.g)" @click="pick(beat.and.g)"><span class="chord-name" x-text="chordName(beat.and.chord)"></span><span class="chord-mask">?</span></span>
                                                            </template>
                                                        </span>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </section>
                        </template>
                        <p class="empty" x-show="!sections.length">{{ __('This song has no chords to practice yet.') }}</p>
                    </main>

                    <div class="test-panel" x-show="settings.mode === 'test' && (question || testDone)" x-cloak>
                        <div class="test-panel-inner">
                            <template x-if="question">
                                <div>
                                    <div class="test-title">
                                        <span>{{ __('Which chord is it?') }}</span>
                                        <button type="button" class="ws-btn" @click="question = null" aria-label="{{ __('Close') }}"><i class="fa-solid fa-xmark"></i></button>
                                    </div>
                                    <div class="test-options">
                                        <template x-for="(option, i) in question.options" :key="option">
                                            <button type="button" class="test-option" @click="answer(option)"><span x-text="option"></span><small x-text="i + 1"></small></button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!question && testDone">
                                <div>
                                    <div class="test-title">
                                        <span x-text="@js(__('You got :right of :total right.')).replace(':right', rightCount).replace(':total', hiddenCount)"></span>
                                    </div>
                                    <div class="test-wrong" x-show="wrongList.length">
                                        <template x-for="item in wrongList" :key="item.g"><span x-text="item.name"></span></template>
                                    </div>
                                    <div class="test-actions">
                                        <button type="button" class="btn" x-show="wrongList.length" @click="retryWrong()"><i class="fa-solid fa-rotate-left"></i> {{ __('Repeat the ones I missed') }}</button>
                                        <button type="button" class="btn" @click="shuffle(); askNext()"><i class="fa-solid fa-shuffle"></i> {{ __('New test') }}</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    @include('music::songs.partials.youtube-mini', ['id' => 'yt-practice'])
                </div>
            </div>
        </div>
    </div>

    <script>
        // Practice page: some chords of the song are hidden ("?"); hovering (or tapping) one shows it.
        // Nothing is saved on the server; the chosen amount, view and size stay in this browser.
        const PRACTICE_KEY = 'practice-settings';
        const PRACTICE_DEFAULTS = { percent: 0, view: 'sheet', scale: 1, mode: 'practice', passing: 'show', cursor: 'show' };

        // A song always opens with every chord shown (study it first), whatever was hidden last time.
        function loadPracticeSettings() {
            try {
                return { ...PRACTICE_DEFAULTS, ...JSON.parse(localStorage.getItem(PRACTICE_KEY) || '{}'), percent: 0 };
            } catch (e) {
                return { ...PRACTICE_DEFAULTS };
            }
        }

        function savePracticeSettings(settings) {
            try {
                localStorage.setItem(PRACTICE_KEY, JSON.stringify(settings));
            } catch (e) {
                // Storage unavailable: the settings last only while the page is open.
            }
        }

        function toSeconds(value) {
            if (typeof value === 'number' && Number.isFinite(value) && value >= 0) return value;
            if (typeof value !== 'string' || !/^\d+(:\d{1,2}){0,2}(\.\d+)?$/.test(value.trim())) return null;
            return value.trim().split(':').reduce((total, part) => total * 60 + Number(part), 0);
        }

        // Chord sheet sections -> [{ label, start, lines: [{ comment } | { units: [{ chord, text, g }] }] }],
        // g numbering every chord of the song in order.
        function practiceSheet(sections) {
            let number = 0;
            // "Back to the start" markers are not practiced.
            return (sections || []).filter(section => section.jump !== 'start').map(section => ({
                label: section.label || String(section.section ?? '').replaceAll('_', ' '),
                start: toSeconds(section.start),
                lines: (section.lines || []).map(line => {
                    const text = String(line ?? '');
                    const comment = /^\{\s*(?:c|comment)\s*:\s*(.*?)\s*\}$/i.exec(text.trim());
                    if (comment) return { comment: comment[1] };
                    if (/^\s*\{/.test(text)) return { comment: '' };
                    const units = [];
                    let last = 0;
                    let chord = null;
                    for (const match of text.matchAll(/\[([^\]]+)\]/g)) {
                        const before = text.slice(last, match.index);
                        if (chord !== null || before) units.push({ chord, text: before });
                        chord = match[1];
                        last = match.index + match[0].length;
                    }
                    units.push({ chord, text: text.slice(last) });
                    units.forEach(unit => unit.g = unit.chord === null ? null : number++);
                    // A line with only silence (N.C.) and no lyrics is not shown.
                    const empty = units.every(unit => unit.text.trim() === '' && (unit.chord === null || unit.chord === ChordTransposer.NO_CHORD));
                    return { units, empty, onlyChords: units.every(unit => unit.text.trim() === '') };
                }),
            }));
        }

        // Chord map as bars, block by block -> [{ label, type, anchor, start, bars: [[beat]] }]: each beat of a bar
        // has the chord starting on it ({ chord, g, passing }), or a "/" while one goes on ("cont") or "–" when
        // empty, and the chord starting on its "and". Chord n of the map is number g = n (hidden, tested, played).
        function practiceMap(structure) {
            const list = (Array.isArray(structure) ? structure : []).filter(section => section && typeof section === 'object' && section.jump !== 'start');
            const perBar = Number(list.find(section => Number(section.beats_per_bar) > 0)?.beats_per_bar) || 4;
            let offset = 0;
            return list.map((section, index) => {
                const chords = chordsOnly(Array.isArray(section.chords) ? section.chords.map(String) : []);
                const passing = Array.isArray(section.passing) ? section.passing : [];
                const durations = Array.isArray(section.durations) ? section.durations.map(Number) : [];
                // Without durations: a bar per chord.
                const beatsOf = (i) => (durations.length === chords.length && durations[i] > 0 ? durations[i] : perBar);
                const ticks = [];
                if (index === 0) for (let k = 0; k < Math.round((Number(section.lead_beats) || 0) * 2); k++) ticks.push(null);
                chords.forEach((chord, i) => {
                    const item = { chord, g: offset + i, passing: passing.includes(i) };
                    const length = Math.max(1, Math.round(beatsOf(i) * 2));
                    for (let k = 0; k < length; k++) ticks.push({ item, starts: k === 0 });
                });
                offset += chords.length;
                const bars = [];
                for (let start = 0; start < ticks.length; start += perBar * 2) {
                    const bar = [];
                    for (let beat = 0; beat < perBar; beat++) {
                        const on = ticks[start + beat * 2];
                        const and = ticks[start + beat * 2 + 1];
                        if (on === undefined && and === undefined) break;
                        bar.push({ item: on?.starts ? on.item : null, cont: !!on && !on.starts, empty: !on, and: and?.starts ? and.item : null });
                    }
                    bars.push(bar);
                }
                return {
                    label: String(section.section ?? '').replaceAll('_', ' '),
                    type: blockType(String(section.section ?? '')),
                    anchor: typeof section.anchor === 'string' ? section.anchor.trim() : '',
                    start: toSeconds(section.start),
                    bars,
                };
            }).filter(section => section.bars.length);
        }

        // Start time (seconds) of each chord of the map, in order, from the blocks' times and the chords' beats; null
        // when the map has no durations (bars) for every block or the song has no BPM.
        function chordTimes(structure, bpm) {
            const list = (Array.isArray(structure) ? structure : []).filter(section => section && typeof section === 'object' && section.jump !== 'start');
            if (!bpm || !list.length) return null;
            const beat = 60 / bpm;
            const times = [];
            let end = 0;
            for (const section of list) {
                const chords = chordsOnly(Array.isArray(section.chords) ? section.chords.map(String) : []);
                const durations = Array.isArray(section.durations) ? section.durations.map(Number) : [];
                if (durations.length !== chords.length || durations.some(value => !(value > 0))) return null;
                let time = toSeconds(section.start) ?? end;
                durations.forEach(value => { times.push(time); time += value * beat; });
                end = time;
            }
            return times;
        }

        function practicePage(data) {
            const song = data.song;
            // The song's MP3 plays instead of the YouTube video when there is one.
            const audio = song.audio_url ? new Audio(song.audio_url) : null;
            if (audio) audio.preload = 'auto';
            const timeline = chordTimes(song.structure, Number(song.bpm));
            const sheet = practiceSheet(song.chord_sheet);
            const map = practiceMap(song.structure);
            const countSheet = sheet.reduce((total, section) => total + section.lines.reduce((sum, line) => sum + (line.units || []).filter(unit => unit.g !== null).length, 0), 0);
            // Every chord of the map, by its number.
            const mapItems = [];
            map.forEach(section => section.bars.flat().forEach(beat => [beat.item, beat.and].forEach(item => { if (item) mapItems[item.g] = item; })));
            const countMap = mapItems.length;
            // Chord of each number, per view.
            const sheetChords = [];
            sheet.forEach(section => section.lines.forEach(line => (line.units || []).forEach(unit => { if (unit.g !== null) sheetChords[unit.g] = unit.chord; })));
            const mapChords = [];
            mapItems.forEach(item => { mapChords[item.g] = item.chord; });
            const shuffled = (list) => list.map(item => [Math.random(), item]).sort((a, b) => a[0] - b[0]).map(pair => pair[1]);
            // Passing chords by number: in the map they are marked; the chord sheet takes them from the map when both
            // have the same chords (chord n of the sheet is chord n of the map).
            const mapPassing = new Set();
            mapItems.forEach(item => { if (item.passing) mapPassing.add(item.g); });
            const sheetFollowsMap = JSON.stringify(sheetChords) === JSON.stringify(mapChords.filter(chord => chord !== undefined));
            const sheetPassing = sheetFollowsMap ? mapPassing : new Set();

            return withYoutubeMini({
                settings: loadPracticeSettings(),
                levels: [
                    { percent: 0, label: @js(__('None')) },
                    { percent: 25, label: @js(__('Easy')) },
                    { percent: 50, label: @js(__('Medium')) },
                    { percent: 75, label: @js(__('Hard')) },
                    { percent: 100, label: @js(__('All')) },
                ],
                hasSheet: countSheet > 0,
                hasMap: countMap > 0,
                view: 'sheet',
                // Chord numbers hidden ({ g: true }) and the hidden ones currently shown by a tap.
                hidden: {},
                revealed: {},
                showAll: false,
                // Test mode: answers ({ g: { right, chosen } }) and the chord being asked ({ g, options, correct }).
                answers: {},
                question: null,
                optionsOpen: false,
                songsOpen: false,
                songSearch: '',
                // Block repeated by the video (its index).
                loop: null,
                loopCooldown: 0,
                originalKey: song.original_key || '',
                // In a setlist: the key chosen for it (the minister's), which the page opens in.
                setlistKey: data.setlist ? (song.setlist_key || '') : '',
                keyLabel(option) {
                    const marks = [];
                    if (option === this.setlistKey) marks.push(song.minister_name || @js(__('setlist')));
                    if (option === this.originalKey) marks.push(@js(__('original')));
                    const pair = data.keys.find(item => item.major === option || item.minor === option);
                    const label = pair ? pair.label : option;
                    return marks.length ? `${label} (${marks.join(', ')})` : label;
                },
                // The setlist's key when practicing a setlist.
                key: song.setlist_key || song.original_key || '',
                // One key per pair of relative keys ("C / Am"), in the song's mode (major or minor), to practice in another key.
                get keyOptions() {
                    const original = ChordTransposer.parseKey(this.originalKey);
                    const keys = data.keys.map(pair => (original?.minor ? pair.minor : pair.major));
                    return this.originalKey && !keys.includes(this.originalKey) ? [this.originalKey, ...keys] : keys;
                },
                time: 0,
                lastCurrent: null,
                lastChord: -1,

                init() {
                    this.view = this.hasSheet && (this.settings.view === 'sheet' || !this.hasMap) ? 'sheet' : 'map';
                    this.shuffle();
                    if (audio) {
                        audio.addEventListener('play', () => { this.playing = true; });
                        audio.addEventListener('pause', () => { this.playing = false; });
                        audio.addEventListener('ended', () => { if (this.loop !== null) this.restartLoop(); });
                    } else {
                        this.$nextTick(() => this.initVideo('yt-practice'));
                    }
                    setInterval(() => this.tick(), 100);
                },

                get sections() { return this.view === 'sheet' ? sheet : map; },
                isPassing(g) { return (this.view === 'sheet' ? sheetPassing : mapPassing).has(g); },
                get hasPassing() { return mapPassing.size > 0; },
                // Passing chords left out of the view (settings: show / hide); silence (N.C.) never shows on the chord sheet.
                hidesPassing(g) { return (this.settings.passing === 'hide' && this.isPassing(g)) || (this.view === 'sheet' && this.isSilent(g)); },
                isSilent(g) { return this.chordAt(g) === ChordTransposer.NO_CHORD; },
                // Chords that can be hidden ("?") and tested: all, or all but the passing ones when those are left out;
                // never silence.
                get eligible() {
                    const count = this.view === 'sheet' ? countSheet : countMap;
                    return Array.from({ length: count }, (_, g) => g).filter(g => !this.hidesPassing(g) && !this.isSilent(g));
                },
                get total() { return this.eligible.length; },
                get hiddenCount() { return Object.keys(this.hidden).length; },

                chordName(chord) { return ChordTransposer.transposeChord(chord, this.originalKey, this.key); },
                chordAt(g) { return (this.view === 'sheet' ? sheetChords : mapChords)[g]; },
                isHidden(g) {
                    if (!this.hidden[g] || this.showAll) return false;
                    return this.settings.mode === 'test' ? !this.answers[g] : !this.revealed[g];
                },
                chordClasses(g) {
                    const answer = this.answers[g];
                    return {
                        'is-hidden': this.isHidden(g),
                        'was-hidden': !!this.hidden[g],
                        'is-right': !!answer && answer.right,
                        'is-wrong': !!answer && !answer.right,
                        'is-asking': this.question?.g === g,
                        'is-passing': this.isPassing(g),
                        'is-playing': this.showCursor && g === this.currentChord,
                    };
                },
                // Practice: a tap (or click) shows a hidden chord until it is tapped again. Test: asks for it.
                pick(g) {
                    if (!this.hidden[g] || this.showAll) return;
                    if (this.settings.mode === 'test') {
                        if (!this.answers[g]) this.ask(g);
                        return;
                    }
                    this.revealed = { ...this.revealed, [g]: !this.revealed[g] };
                },

                // ---- Test mode ----
                setMode(mode) {
                    this.settings.mode = mode;
                    savePracticeSettings(this.settings);
                    this.answers = {};
                    this.question = null;
                    this.revealed = {};
                    this.showAll = false;
                },
                get answeredCount() { return Object.keys(this.answers).length; },
                get rightCount() { return Object.values(this.answers).filter(answer => answer.right).length; },
                get testDone() { return this.hiddenCount > 0 && this.answeredCount === this.hiddenCount; },
                get wrongList() {
                    return Object.keys(this.answers).map(Number).sort((a, b) => a - b)
                        .filter(g => !this.answers[g].right)
                        .map(g => ({ g, name: this.chordName(this.chordAt(g)) }));
                },
                // The right chord and 3 others: chords of this song first, then usual chords of the key.
                ask(g) {
                    const correct = this.chordName(this.chordAt(g));
                    const fromSong = [...new Set((this.view === 'sheet' ? sheetChords : mapChords).filter(chord => chord !== ChordTransposer.NO_CHORD).map(chord => this.chordName(chord)))];
                    const minor = !!ChordTransposer.parseKey(this.key)?.minor;
                    const fromKey = (minor ? ['Am', 'C', 'Dm', 'Em', 'F', 'G', 'E'] : ['C', 'Dm', 'Em', 'F', 'G', 'Am', 'D'])
                        .map(chord => ChordTransposer.transposeChord(chord, minor ? 'Am' : 'C', this.key));
                    const others = [...shuffled(fromSong), ...shuffled(fromKey)].filter((chord, i, list) => chord !== correct && list.indexOf(chord) === i);
                    this.question = { g, correct, options: shuffled([correct, ...others.slice(0, 3)]) };
                    this.$nextTick(() => this.$root.querySelector(`[data-g="${g}"]`)?.scrollIntoView({ block: 'center', behavior: 'smooth' }));
                },
                // Records the answer and asks the next hidden chord of the song.
                answer(option) {
                    const { g, correct } = this.question;
                    this.answers = { ...this.answers, [g]: { right: option === correct, chosen: option } };
                    this.question = null;
                    this.askNext(g);
                },
                askNext(after = -1) {
                    const pending = Object.keys(this.hidden).map(Number).sort((a, b) => a - b).filter(g => !this.answers[g]);
                    const next = pending.find(g => g > after) ?? pending[0];
                    if (next !== undefined) this.ask(next);
                },
                retryWrong() {
                    this.hidden = Object.fromEntries(this.wrongList.map(item => [item.g, true]));
                    this.answers = {};
                    this.askNext();
                },

                // Spread over the whole song: the chords are split into as many equal stretches as chords to hide,
                // and one chord of each stretch is drawn.
                shuffle() {
                    const eligible = this.eligible;
                    const total = eligible.length;
                    // 0% shows every chord; any other amount hides at least one.
                    const count = this.settings.percent === 0 ? 0
                        : Math.min(total, Math.max(total ? 1 : 0, Math.round(total * this.settings.percent / 100)));
                    const hidden = {};
                    for (let i = 0; i < count; i++) {
                        const from = Math.floor(i * total / count);
                        const to = Math.floor((i + 1) * total / count);
                        hidden[eligible[from + Math.floor(Math.random() * (to - from))]] = true;
                    }
                    this.hidden = hidden;
                    this.revealed = {};
                    this.answers = {};
                    this.question = null;
                    this.showAll = false;
                },
                setPassing(value) {
                    this.settings.passing = value;
                    savePracticeSettings(this.settings);
                    this.shuffle();
                },
                setPercent(percent) {
                    this.settings.percent = percent;
                    savePracticeSettings(this.settings);
                    this.shuffle();
                },
                setView(view) {
                    this.view = view;
                    this.settings.view = view;
                    savePracticeSettings(this.settings);
                    this.lastCurrent = null;
                    this.loop = null;
                    this.shuffle();
                },
                toggleShowAll() {
                    this.showAll = !this.showAll;
                    if (!this.showAll) this.revealed = {};
                },
                zoom(step) {
                    this.settings.scale = Math.min(1.6, Math.max(0.8, Math.round((this.settings.scale + step * 0.1) * 10) / 10));
                    savePracticeSettings(this.settings);
                },

                // The place being played, lit and followed on the screen (or not: the recording is not always exact).
                get showCursor() { return this.settings.cursor !== 'hide'; },
                setCursor(value) {
                    this.settings.cursor = value;
                    savePracticeSettings(this.settings);
                },

                // ---- Player: the song's MP3, or its YouTube video (shared small player, see youtube-mini.js) ----
                get hasPlayer() { return !!audio || !!this.videoId; },
                // Ready to play and seek.
                get canPlay() { return !!audio || this.playerReady; },
                togglePlay() {
                    if (audio) return audio.paused ? audio.play() : audio.pause();
                    this.toggleVideo();
                },
                seek(time) {
                    if (!audio) return this.seekVideo(time);
                    audio.currentTime = time;
                    audio.play();
                },
                tick() {
                    if (!this.canPlay) return;
                    this.time = audio ? audio.currentTime : this.videoCurrentTime();
                    // Playing, or (video) loading, which often happens right at the end of a block.
                    const state = audio ? (audio.paused ? 2 : 1) : this.videoState();
                    // Repeating a block: back to its start when the next block starts (or the player jumped out of it).
                    const range = this.loop === null ? null : this.loopRange(this.loop);
                    if (range && (state === 1 || state === 3) && performance.now() > this.loopCooldown
                        && (this.time >= range.end - 0.3 || this.time < range.start - 0.5)) {
                        this.restartLoop();
                    }
                    // While playing, the chord being played is kept in view (or the current block, without chord times).
                    if (!this.showCursor) return;
                    const chord = this.currentChord;
                    const current = this.currentIndex;
                    if (state === 1 && chord >= 0 && chord !== this.lastChord) {
                        this.scrollToChord(chord);
                    } else if (state === 1 && chord < 0 && current !== null && current !== this.lastCurrent) {
                        this.$root.querySelector(`[data-section="${current}"]`)?.scrollIntoView({ block: 'start', behavior: 'smooth' });
                    }
                    this.lastChord = chord;
                    this.lastCurrent = current;
                },
                // Number of the chord being played (the n-th of the map; in the chord sheet only when it has the
                // map's chords), or -1.
                get currentChord() {
                    if (!timeline || !this.canPlay || (this.time === 0 && !this.playing)) return -1;
                    if (this.view === 'sheet' && !sheetFollowsMap) return -1;
                    let n = -1;
                    while (n + 1 < timeline.length && timeline[n + 1] <= this.time + 0.05) n++;
                    return n;
                },
                // Scrolls only when the chord is leaving the comfortable middle of the screen.
                scrollToChord(g) {
                    const element = this.$root.querySelector(`[data-g="${g}"]`);
                    if (!element) return;
                    const box = element.getBoundingClientRect();
                    if (box.top < window.innerHeight * .25 || box.bottom > window.innerHeight * .7) {
                        window.scrollBy({ top: box.top - window.innerHeight * .35, behavior: 'smooth' });
                    }
                },
                // Block being played: the one with the latest start not after the player's time.
                get currentIndex() {
                    if (!this.canPlay) return null;
                    let found = null;
                    this.sections.forEach((section, index) => {
                        if (section.start !== null && section.start <= this.time + 0.2) found = index;
                    });
                    return found;
                },
                canSeek(section) { return this.canPlay && section.start !== null; },
                seekTo(section) {
                    if (this.canSeek(section)) this.seek(section.start);
                },
                // A block is played from its start to the start of the next timed block (or the end of the video).
                loopRange(index) {
                    const start = this.sections[index]?.start;
                    if (start === null || start === undefined) return null;
                    const next = this.sections.slice(index + 1).find(section => section.start !== null && section.start > start);
                    return { start, end: next ? next.start : (audio ? (audio.duration || Infinity) : this.videoDuration()) };
                },
                toggleLoop(index) {
                    this.loop = this.loop === index ? null : index;
                    if (this.loop !== null) this.restartLoop();
                },
                restartLoop() {
                    const range = this.loopRange(this.loop);
                    if (!range) return;
                    // The player reports the old time for a moment after a jump: no new jump meanwhile.
                    this.loopCooldown = performance.now() + 1000;
                    this.time = range.start;
                    this.seek(range.start);
                },
                formatTime(seconds) {
                    const total = Math.max(0, Math.round(seconds || 0));
                    return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
                },

                // Space plays/pauses; S draws other chords to hide; 1-4 answer the question in test mode.
                onKey(event) {
                    if (event.target.closest?.('input, textarea, select')) return;
                    if (this.question && /^[1-4]$/.test(event.key)) {
                        const option = this.question.options[Number(event.key) - 1];
                        if (option) this.answer(option);
                        return;
                    }
                    if (event.code === 'Space' && this.hasPlayer) { event.preventDefault(); this.togglePlay(); }
                    if (event.key === 's' || event.key === 'S') this.shuffle();
                },
            }, audio ? null : song.youtube_url, {
                // The last block ends with the video: start it again.
                onEnded() { if (this.loop !== null) this.restartLoop(); },
                // Above the test panel when it is open.
                bottomOffset() { return this.settings.mode === 'test' && (this.question || this.testDone) ? '9.5rem' : null; },
            });
        }
    </script>
</x-app-layout>
