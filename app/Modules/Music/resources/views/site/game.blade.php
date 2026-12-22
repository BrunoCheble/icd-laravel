<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1e1b4b">
    <title>{{ $song ? $song['title'] . ' · ' : '' }}{{ __('Chord game') }} · {{ config('app.name', 'Laravel') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="{{ asset('js/chord-transposer.js') }}?v={{ filemtime(public_path('js/chord-transposer.js')) }}"></script>
    <style>
        [x-cloak] { display: none !important; }
        html, body { margin: 0; min-height: 100%; background: #1e1b4b; }
        body { color: #fff; font-family: ui-rounded, "SF Pro Rounded", system-ui, sans-serif; }

        /* ---- Song list ---- */
        .pick { max-width: 34rem; margin: 0 auto; padding: max(1.2rem, env(safe-area-inset-top)) 1rem 3rem; min-height: 100vh; box-sizing: border-box;
            background: radial-gradient(circle at 15% 0%, rgba(236, 72, 153, .3), transparent 40%), radial-gradient(circle at 100% 20%, rgba(59, 130, 246, .3), transparent 45%); }
        .pick h1 { margin: .4rem 0 0; font-size: 2rem; font-weight: 900; }
        .pick h1 i { color: #facc15; }
        .pick > p { margin: .3rem 0 1rem; opacity: .8; }
        .pick-search { width: 100%; box-sizing: border-box; padding: .8rem 1rem; border: 0; border-radius: 1rem; background: rgba(255, 255, 255, .12); color: #fff; font-size: 1rem; }
        .pick-search::placeholder { color: rgba(255, 255, 255, .55); }
        .pick-list { display: grid; gap: .5rem; margin-top: 1rem; }
        .pick-song { display: flex; align-items: center; gap: .8rem; padding: .8rem .9rem; border-radius: 1rem; background: rgba(255, 255, 255, .08); color: #fff; text-decoration: none; }
        .pick-song:active { transform: translateY(2px); }
        .pick-song span:first-child { flex: 1; min-width: 0; }
        .pick-song strong { display: block; font-weight: 800; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pick-song small { opacity: .65; }
        .pick-key { flex: none; padding: .15rem .55rem; border-radius: 999px; background: rgba(0, 0, 0, .25); font-size: .8rem; font-weight: 800; }
        .pick-best { flex: none; display: flex; flex-direction: column; align-items: flex-end; font-size: .7rem; opacity: .9; }
        .pick-best .fa-star { color: #facc15; font-size: .75rem; }
        .pick-best .fa-star.is-off { color: rgba(255, 255, 255, .2); }
        .pick-empty { margin-top: 2rem; text-align: center; opacity: .7; }

        /* ---- Game: full screen, made for the phone ---- */
        .game {
            position: fixed; inset: 0; z-index: 60; display: flex; flex-direction: column; overflow: hidden;
            padding: max(.6rem, env(safe-area-inset-top)) max(.75rem, env(safe-area-inset-right)) max(.75rem, env(safe-area-inset-bottom)) max(.75rem, env(safe-area-inset-left));
            color: #fff; font-family: ui-rounded, "SF Pro Rounded", system-ui, sans-serif; user-select: none; -webkit-user-select: none; touch-action: manipulation;
            background: radial-gradient(circle at 15% 10%, rgba(236, 72, 153, .35), transparent 40%), radial-gradient(circle at 90% 30%, rgba(59, 130, 246, .35), transparent 45%), linear-gradient(165deg, #1e1b4b 0%, #312e81 50%, #4c1d95 100%);
        }
        .game.is-shaking { animation: g-shake .4s; }
        @keyframes g-shake { 20% { transform: translateX(-8px); } 40% { transform: translateX(7px); } 60% { transform: translateX(-5px); } 80% { transform: translateX(3px); } }
        .game-page .yt-mini { z-index: 70; top: max(7.6rem, calc(env(safe-area-inset-top) + 7rem)) !important; bottom: auto !important; right: .75rem !important; left: auto !important; width: 8.5rem !important; transform: none; border: 2px solid rgba(255, 255, 255, .4); }
        .game-page .yt-mini.is-off { transform: translateX(calc(100% + 3rem)); }
        .game-page .yt-mini .yt-drag { display: none; }

        .g-top { display: flex; align-items: center; gap: .6rem; }
        .g-icon { flex: none; width: 2.6rem; height: 2.6rem; border-radius: 999px; border: 0; background: rgba(255, 255, 255, .14); color: #fff; font-size: 1.05rem; cursor: pointer; }
        .g-icon.is-on { background: #fff; color: #4c1d95; }
        .g-progress { flex: 1; height: .7rem; border-radius: 999px; background: rgba(255, 255, 255, .15); overflow: hidden; }
        .g-progress span { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #22d3ee, #a3e635); transition: width .3s; }
        .g-score { min-width: 4.5rem; text-align: right; font-size: 1.35rem; font-weight: 900; font-variant-numeric: tabular-nums; text-shadow: 0 2px 0 rgba(0, 0, 0, .3); }
        .g-score small { display: block; font-size: .6rem; font-weight: 700; letter-spacing: .12em; opacity: .7; }

        .g-bar { display: flex; align-items: center; gap: .5rem; margin-top: .7rem; }
        .g-section { display: inline-flex; align-items: center; gap: .35rem; padding: .35rem .8rem; border: 0; border-radius: 999px; background: rgba(255, 255, 255, .16); color: #fff; font-size: .8rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; cursor: pointer; }
        .g-combo { margin-left: auto; display: inline-flex; align-items: center; gap: .3rem; padding: .3rem .7rem; border-radius: 999px; background: rgba(0, 0, 0, .25); font-weight: 900; font-variant-numeric: tabular-nums; }
        .g-combo .fa-fire { color: #fb923c; }
        .g-combo.is-hot { background: linear-gradient(90deg, #f97316, #ec4899); animation: g-pulse 1s infinite; }
        .g-combo em { font-style: normal; padding: 0 .35rem; border-radius: .4rem; background: #facc15; color: #4c1d95; font-size: .8rem; }
        @keyframes g-pulse { 50% { transform: scale(1.07); } }
        .g-menu { position: absolute; z-index: 5; top: 6.5rem; left: .75rem; right: .75rem; max-height: 50vh; overflow-y: auto; padding: .4rem; border-radius: 1rem; background: #1e1b4b; box-shadow: 0 20px 40px rgba(0, 0, 0, .5); }
        .g-menu button { display: block; width: 100%; padding: .75rem .9rem; border: 0; border-radius: .7rem; background: none; color: #fff; text-align: left; font-weight: 700; cursor: pointer; }
        .g-menu button:hover, .g-menu button.is-current { background: rgba(255, 255, 255, .12); }
        .g-menu button { display: flex; align-items: center; gap: .5rem; }
        .g-menu button small { margin-left: auto; font-weight: 600; opacity: .6; font-variant-numeric: tabular-nums; }
        .g-menu .g-menu-repeat { margin-bottom: .3rem; background: #facc15; color: #4c1d95; }
        .g-menu .g-menu-repeat:hover { background: #fde047; }

        .g-stage { position: relative; flex: 1; min-height: 0; display: flex; flex-direction: column; justify-content: center; gap: 1.2rem; padding: 1rem .25rem; }
        .g-line { display: flex; flex-wrap: wrap; align-items: flex-end; row-gap: .4rem; font-size: clamp(1.15rem, 5vw, 1.6rem); line-height: 1.25; }
        .g-line.is-next { font-size: clamp(.9rem, 3.6vw, 1.1rem); opacity: .45; }
        /* Lines already being sung (the chord just answered goes on over them) */
        .g-line.is-past { font-size: clamp(1rem, 4.2vw, 1.3rem); opacity: .75; }
        .g-seg { display: inline-flex; flex-direction: column; }
        .g-text { white-space: pre; font-weight: 600; min-height: 1.25em; }
        .g-slot { align-self: flex-start; min-width: 1.6em; min-height: 1.45em; margin-right: .3em; padding: 0 .3em; border-radius: .45rem; font-weight: 900; font-size: .95em; text-align: center; }
        .g-slot.is-hidden { border: 2px dashed rgba(255, 255, 255, .35); color: rgba(255, 255, 255, .5); }
        .g-slot.is-current { border: 0; background: #facc15; color: #4c1d95; box-shadow: 0 0 0 4px rgba(250, 204, 21, .35), 0 0 24px rgba(250, 204, 21, .7); animation: g-pulse .9s infinite; }
        .g-slot.is-right { color: #4ade80; }
        .g-slot.is-wrong { color: #fff; background: #ef4444; }
        .g-slot.is-shown { color: rgba(255, 255, 255, .75); }
        .g-slot.is-empty { visibility: hidden; }
        .g-pop { position: absolute; left: 50%; top: 42%; transform: translateX(-50%); font-size: 2rem; font-weight: 900; white-space: nowrap; pointer-events: none; text-shadow: 0 3px 0 rgba(0, 0, 0, .35); animation: g-up .9s ease-out forwards; }
        .g-pop.is-right { color: #a3e635; }
        .g-pop.is-wrong { color: #fda4af; font-size: 1.5rem; }
        @keyframes g-up { 0% { opacity: 0; transform: translate(-50%, 10px) scale(.6); } 20% { opacity: 1; transform: translate(-50%, 0) scale(1.15); } 100% { opacity: 0; transform: translate(-50%, -60px) scale(1); } }
        .g-banner { position: absolute; left: 50%; top: 18%; transform: translateX(-50%); padding: .4rem 1.2rem; border-radius: 999px; background: linear-gradient(90deg, #f97316, #ec4899); font-size: 1.5rem; font-weight: 900; white-space: nowrap; pointer-events: none; animation: g-banner 1.4s ease-out forwards; box-shadow: 0 10px 30px rgba(236, 72, 153, .5); }
        @keyframes g-banner { 0% { opacity: 0; transform: translateX(-50%) scale(.3) rotate(-8deg); } 15% { opacity: 1; transform: translateX(-50%) scale(1.15) rotate(3deg); } 25% { transform: translateX(-50%) scale(1) rotate(0); } 80% { opacity: 1; } 100% { opacity: 0; transform: translateX(-50%) translateY(-20px); } }

        .g-pads { display: grid; gap: .6rem; padding-bottom: .4rem; }
        .g-pad {
            position: relative; height: clamp(3.8rem, 10vh, 5.6rem); border: 0; border-radius: 1.1rem; background: var(--pad); color: #fff; cursor: pointer;
            font-size: clamp(1.3rem, 5.5vw, 1.8rem); font-weight: 900; text-shadow: 0 2px 0 rgba(0, 0, 0, .3);
            box-shadow: 0 6px 0 rgba(0, 0, 0, .35), inset 0 2px 0 rgba(255, 255, 255, .35); transition: transform .06s, box-shadow .06s;
        }
        .g-pad:active { transform: translateY(5px); box-shadow: 0 1px 0 rgba(0, 0, 0, .35), inset 0 2px 0 rgba(255, 255, 255, .35); }
        .g-pad small { position: absolute; top: .35rem; left: .55rem; font-size: .65rem; opacity: .7; }
        .g-pad.is-flash-right { box-shadow: 0 0 0 4px #fff, 0 0 30px 6px #a3e635; }
        .g-pad.is-flash-wrong { filter: grayscale(.7) brightness(.7); }
        .g-pad.is-dim { opacity: .55; }

        .g-card { position: absolute; z-index: 6; inset: 0; display: flex; align-items: flex-end; justify-content: center; padding: 1rem; background: rgba(15, 10, 40, .6); backdrop-filter: blur(4px); }
        .g-card-box { width: min(24rem, 100%); padding: 1.4rem 1.2rem; border-radius: 1.4rem; background: linear-gradient(170deg, #4338ca, #6d28d9); text-align: center; box-shadow: 0 25px 50px rgba(0, 0, 0, .5); animation: g-in .35s ease-out; }
        @keyframes g-in { from { opacity: 0; transform: scale(.85) translateY(20px); } }
        .g-card h2 { margin: 0; font-size: 1.6rem; font-weight: 900; }
        .g-card p { margin: .35rem 0 0; opacity: .85; }
        .g-stars { display: flex; justify-content: center; gap: .4rem; margin: .2rem 0 .4rem; font-size: 2.6rem; }
        .g-stars i { color: rgba(255, 255, 255, .2); }
        .g-stars i.is-on { color: #facc15; text-shadow: 0 0 20px rgba(250, 204, 21, .7); animation: g-in .5s ease-out backwards; }
        .g-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; margin-top: 1rem; }
        .g-stats div { padding: .55rem .3rem; border-radius: .8rem; background: rgba(0, 0, 0, .2); font-size: .7rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; opacity: .9; }
        .g-stats strong { display: block; font-size: 1.3rem; letter-spacing: 0; }
        .g-stats em { display: block; margin-top: .15rem; font-style: normal; font-size: .72rem; letter-spacing: 0; text-transform: none; }
        .g-stats em.is-good { color: #bef264; }
        .g-stats em.is-good .fa-trophy { color: #facc15; }
        .g-stats em.is-bad { color: #fecaca; }
        .g-train { margin-top: 1rem; }
        .g-train-label { font-size: .7rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; opacity: .7; }
        .g-blocks { display: grid; gap: .4rem; margin-top: .4rem; }
        .g-blocks button { display: flex; align-items: center; gap: .55rem; width: 100%; padding: .6rem .85rem; border: 0; border-radius: .9rem; background: rgba(0, 0, 0, .22); color: #fff; text-align: left; cursor: pointer; }
        .g-blocks button:active { transform: translateY(2px); }
        .g-blocks strong { font-size: .95rem; font-weight: 900; letter-spacing: .05em; text-transform: uppercase; }
        .g-blocks small { color: #fecaca; font-weight: 700; }
        .g-blocks .fa-rotate { font-size: .8rem; opacity: .8; }
        .g-blocks .g-go { margin-left: auto; color: #facc15; }
        .game-page.is-ended .yt-mini { visibility: hidden; }
        .g-big { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; width: 100%; min-height: 3.4rem; margin-top: 1.1rem; border: 0; border-radius: 1rem; background: #facc15; color: #4c1d95; font-size: 1.2rem; font-weight: 900; cursor: pointer; box-shadow: 0 6px 0 #a16207; }
        .g-big:active { transform: translateY(4px); box-shadow: 0 2px 0 #a16207; }
        .g-link { margin-top: .7rem; border: 0; background: none; color: #fff; opacity: .8; font-weight: 700; cursor: pointer; }
        .g-levels { display: grid; grid-template-columns: repeat(3, 1fr); gap: .45rem; margin-top: 1rem; }
        .g-levels button { padding: .55rem .3rem; border: 2px solid transparent; border-radius: .9rem; background: rgba(0, 0, 0, .25); color: #fff; cursor: pointer; }
        .g-levels button strong { display: block; font-size: 1rem; font-weight: 900; }
        .g-levels button small { font-size: .72rem; opacity: .75; }
        .g-levels button.is-active { border-color: #facc15; background: rgba(250, 204, 21, .18); }
        .g-toggle { display: inline-flex; align-items: center; gap: .5rem; margin-top: 1rem; padding: .5rem .8rem; border: 0; border-radius: 999px; background: rgba(0, 0, 0, .25); color: #fff; font-weight: 700; cursor: pointer; }
        .g-toggle i { color: rgba(255, 255, 255, .45); }
        .g-toggle.is-on i { color: #a3e635; }

        .g-back { margin-top: .9rem; color: #fff; opacity: .8; font-weight: 700; text-decoration: none; display: inline-block; }
        .g-key { margin-top: .8rem; padding: .45rem 2rem .45rem .8rem; border: 0; border-radius: 999px; background-color: rgba(0, 0, 0, .25); color: #fff; font-weight: 800; }
        .g-key option { color: #111; }

        /* ---- Report a problem in the chord sheet ---- */
        .g-sheet { position: absolute; z-index: 8; inset: 0; display: flex; align-items: flex-end; background: rgba(15, 10, 40, .6); }
        .g-sheet-box { width: 100%; max-width: 30rem; margin: 0 auto; padding: 1.2rem 1rem max(1rem, env(safe-area-inset-bottom)); border-radius: 1.4rem 1.4rem 0 0; background: #312e81; animation: g-in .25s ease-out; }
        .g-sheet h3 { margin: 0; font-size: 1.2rem; font-weight: 900; }
        .g-sheet p { margin: .3rem 0 0; font-size: .85rem; opacity: .8; }
        .g-kinds { display: grid; grid-template-columns: 1fr 1fr; gap: .45rem; margin-top: .9rem; }
        .g-kinds button { padding: .7rem .5rem; border: 2px solid transparent; border-radius: .9rem; background: rgba(0, 0, 0, .25); color: #fff; font-weight: 800; cursor: pointer; }
        .g-kinds button.is-active { border-color: #facc15; background: rgba(250, 204, 21, .18); }
        .g-sheet textarea, .g-sheet input { width: 100%; box-sizing: border-box; margin-top: .6rem; padding: .7rem .8rem; border: 0; border-radius: .9rem; background: rgba(0, 0, 0, .25); color: #fff; font: inherit; }
        .g-sheet textarea::placeholder, .g-sheet input::placeholder { color: rgba(255, 255, 255, .5); }
        .g-sheet .g-big:disabled { opacity: .5; }
        .g-sheet .g-link { display: block; margin: .7rem auto 0; }
        .g-toast { position: absolute; z-index: 9; left: 50%; bottom: 7rem; transform: translateX(-50%); padding: .6rem 1rem; border-radius: 999px; background: #22c55e; font-weight: 800; white-space: nowrap; animation: g-in .25s ease-out; }
    </style>
</head>

<body>
    @if (! $song)
        {{-- The songs: a tap opens the game; the best score kept in this browser shows next to each one --}}
        <main class="pick" x-data="gamePicker(@js($songs))">
            <h1><i class="fa-solid fa-gamepad"></i> {{ __('Chord game') }}</h1>
            <p>{{ __('Pick a song, play it and choose each chord when it comes.') }}</p>
            <input type="search" class="pick-search" x-model="search" placeholder="{{ __('Title or artist') }}" aria-label="{{ __('Search') }}">
            <div class="pick-list">
                <template x-for="item in filtered" :key="item.id">
                    <a class="pick-song" :href="`{{ url('play') }}/${item.id}`">
                        <span><strong x-text="item.title"></strong><small x-text="item.artist"></small></span>
                        <span class="pick-best" x-show="best(item.id)">
                            <span><template x-for="n in 3" :key="n"><i class="fa-solid fa-star" :class="{ 'is-off': n > (best(item.id)?.stars ?? 0) }"></i></template></span>
                            <span x-text="`${best(item.id)?.accuracy}%`"></span>
                        </span>
                        <span class="pick-key" x-show="item.key" x-text="item.key"></span>
                    </a>
                </template>
            </div>
            <p class="pick-empty" x-show="!filtered.length" x-cloak>{{ __('No song found.') }}</p>
        </main>
    @else
        <div class="game game-page" x-data="chordGame(@js(['song' => $song, 'keys' => $keys]))" :class="{ 'is-shaking': shaking, 'is-ended': stage === 'end' || report.open || menu }" @keydown.window="onKey($event)">
            <div class="g-top">
                <a class="g-icon" href="{{ url('play') }}" aria-label="{{ __('Songs') }}" style="display: inline-flex; align-items: center; justify-content: center; text-decoration: none;"><i class="fa-solid fa-xmark"></i></a>
                <button type="button" class="g-icon" x-show="hasPlayer" @click="togglePlay()" :aria-label="playing ? @js(__('Pause')) : @js(__('Play'))"><i class="fa-solid" :class="playing ? 'fa-pause' : 'fa-play'"></i></button>
                <div class="g-progress"><span :style="`width: ${progress}%`"></span></div>
                <div class="g-score"><small>{{ __('Points') }}</small><span x-text="score"></span></div>
            </div>
            <div class="g-bar">
                <button type="button" class="g-icon" @click="lineJump(-1)" aria-label="{{ __('Previous line') }}"><i class="fa-solid fa-backward-step"></i></button>
                <button type="button" class="g-section" @click="menu = !menu"><span x-text="sectionLabel"></span><i class="fa-solid fa-caret-down"></i></button>
                <button type="button" class="g-icon" @click="lineJump(1)" aria-label="{{ __('Next line') }}"><i class="fa-solid fa-forward-step"></i></button>
                <button type="button" class="g-icon" @click="openReport()" aria-label="{{ __('Report a problem') }}" title="{{ __('Report a problem') }}"><i class="fa-solid fa-flag"></i></button>
                <span class="g-combo" :class="{ 'is-hot': streak >= 5 }"><i class="fa-solid fa-fire"></i><span x-text="streak"></span><em x-show="multiplier > 1" x-text="`x${multiplier}`"></em></span>
            </div>
            {{-- Back (or forward) to a part: the game, and the music too when the part has its time --}}
            <div class="g-menu" x-show="menu" x-cloak @click.outside="menu = false">
                <button type="button" class="g-menu-repeat" @click="menu = false; goToPart(currentPart)" x-show="currentPart"><i class="fa-solid fa-rotate-left"></i> {{ __('Repeat this part') }}</button>
                <template x-for="item in sectionList" :key="item.first">
                    <button type="button" :class="{ 'is-current': item.first === currentPart?.first }" @click="menu = false; goToPart(item)">
                        <span x-text="item.label"></span><small x-show="item.start !== null" x-text="formatTime(item.start)"></small>
                    </button>
                </template>
            </div>

            <div class="g-stage">
                <template x-for="(line, li) in visibleLines" :key="`${line.index}`">
                    <div class="g-line" :class="`is-${line.role}`">
                        <template x-for="(unit, u) in line.units" :key="u">
                            <span class="g-seg">
                                <span class="g-slot" :class="slotClass(unit)" x-text="slotText(unit)"></span>
                                <span class="g-text" x-text="unit.text"></span>
                            </span>
                        </template>
                    </div>
                </template>
                <template x-if="pop"><div class="g-pop" :class="pop.kind" :key="pop.id" x-text="pop.text"></div></template>
                <template x-if="banner"><div class="g-banner" :key="banner.id" x-text="banner.text"></div></template>
            </div>

            <div class="g-pads" :style="`grid-template-columns: repeat(${padColumns}, minmax(0, 1fr))`">
                <template x-for="(option, i) in (question ? question.options : chords)" :key="option">
                    <button type="button" class="g-pad" :style="`--pad: ${padColor(option)}`" :disabled="!question"
                        :class="{ 'is-flash-right': flash && flash.right === option, 'is-flash-wrong': flash && flash.wrong === option, 'is-dim': !question }"
                        @click="answer(option)"><small x-show="i < 9" x-text="i + 1"></small><span x-text="option"></span></button>
                </template>
            </div>

            {{-- Before playing --}}
            <div class="g-card" x-show="stage === 'start'" x-cloak>
                <div class="g-card-box">
                    <div class="g-stars"><i class="fa-solid fa-guitar is-on"></i></div>
                    <h2>{{ $song['title'] }}</h2>
                    <p>{{ $song['artist'] }} · <span x-text="`${total} ` + @js(__('chords'))"></span></p>
                    <select class="g-key" x-model="key" aria-label="{{ __('Key') }}">
                        <template x-for="option in keyOptions" :key="option">
                            <option :value="option" x-text="keyLabel(option)" :selected="option === key"></option>
                        </template>
                    </select>
                    <p style="font-size: .9rem;">{{ __('When each chord comes, tap its button. Got lost, or the song repeats a part? Use ◀ ▶ or the part\'s name.') }}</p>
                    <div class="g-levels" role="group" aria-label="{{ __('Difficulty') }}">
                        <button type="button" :class="{ 'is-active': prefs.level === 'easy' }" @click="setLevel('easy')"><strong>{{ __('Easy') }}</strong><small>3 {{ __('buttons') }}</small></button>
                        <button type="button" :class="{ 'is-active': prefs.level === 'medium' }" @click="setLevel('medium')"><strong>{{ __('Medium') }}</strong><small>5 {{ __('buttons') }}</small></button>
                        <button type="button" :class="{ 'is-active': prefs.level === 'hard' }" @click="setLevel('hard')"><strong>{{ __('Hard') }}</strong><small>{{ __('all') }}</small></button>
                    </div>
                    <button type="button" class="g-toggle" :class="{ 'is-on': prefs.pauseOnMiss }" @click="prefs.pauseOnMiss = !prefs.pauseOnMiss; savePrefs()">
                        <i class="fa-solid" :class="prefs.pauseOnMiss ? 'fa-toggle-on' : 'fa-toggle-off'"></i> {{ __('Pause when I miss') }}
                    </button>
                    <button type="button" class="g-big" @click="start()"><i class="fa-solid fa-play"></i> <span x-text="hasPlayer ? @js(__('Start playing')) : @js(__('Start without music'))"></span></button>
                    <a class="g-back" href="{{ url('play') }}"><i class="fa-solid fa-arrow-left"></i> {{ __('Other songs') }}</a>
                </div>
            </div>

            {{-- The end --}}
            <div class="g-card" x-show="stage === 'end'" x-cloak>
                <div class="g-card-box">
                    <div class="g-stars">
                        <template x-for="n in 3" :key="n"><i class="fa-solid fa-star" :class="{ 'is-on': n <= stars }" :style="`animation-delay: ${n * .25}s`"></i></template>
                    </div>
                    <h2 x-text="verdict"></h2>
                    <div class="g-stats">
                        <div><strong x-text="score"></strong>{{ __('Points') }}<em class="is-good" x-show="result?.record"><i class="fa-solid fa-trophy"></i> {{ __('record') }}</em></div>
                        <div><strong x-text="`${accuracy}%`"></strong>{{ __('Right') }}<em x-show="trend" :class="trend?.kind" :title="@js(__('Compared with your average'))" x-text="trend?.text"></em></div>
                        <div><strong x-text="bestStreak"></strong>{{ __('Best combo') }}</div>
                    </div>
                    <div class="g-train" x-show="practiceBlocks.length">
                        <span class="g-train-label">{{ __('To practice') }}</span>
                        <div class="g-blocks">
                            <template x-for="block in practiceBlocks" :key="block.label">
                                <button type="button" @click="trainBlock(block.label)" :title="block.again ? @js(__('Also missed in earlier games')) : ''">
                                    <strong x-text="block.label"></strong>
                                    <small x-text="(block.misses === 1 ? @js(__('1 miss')) : @js(__(':n misses')).replace(':n', block.misses))"></small>
                                    <i class="fa-solid fa-rotate" x-show="block.again"></i>
                                    <i class="fa-solid fa-play g-go"></i>
                                </button>
                            </template>
                        </div>
                    </div>
                    <button type="button" class="g-big" @click="restart(true)"><i class="fa-solid fa-rotate-left"></i> {{ __('Play again') }}</button>
                    <a class="g-back" href="{{ url('play') }}"><i class="fa-solid fa-arrow-left"></i> {{ __('Other songs') }}</a>
                </div>
            </div>

            {{-- Report a problem in the chord sheet (goes to the suggestions page) --}}
            <div class="g-sheet" x-show="report.open" x-cloak @click.self="report.open = false">
                <div class="g-sheet-box">
                    <h3><i class="fa-solid fa-flag"></i> {{ __('Something wrong in the chord sheet?') }}</h3>
                    <p x-text="reportPlace"></p>
                    <div class="g-kinds">
                        @foreach (\App\Modules\Music\Services\ReportSongErrorService::KINDS as $kind => $label)
                            <button type="button" :class="{ 'is-active': report.kind === '{{ $kind }}' }" @click="report.kind = '{{ $kind }}'">{{ __($label) }}</button>
                        @endforeach
                    </div>
                    <textarea rows="2" maxlength="500" x-model="report.note" placeholder="{{ __('What is wrong? (optional)') }}"></textarea>
                    <input type="text" maxlength="60" x-model="report.author" placeholder="{{ __('Your name (optional)') }}">
                    <button type="button" class="g-big" :disabled="!report.kind || report.sending" @click="sendReport()"><i class="fa-solid fa-paper-plane"></i> {{ __('Send') }}</button>
                    <button type="button" class="g-link" @click="report.open = false">{{ __('Cancel') }}</button>
                </div>
            </div>
            <div class="g-toast" x-show="toast" x-cloak x-text="toast"></div>

            @include('music::songs.partials.youtube-mini', ['id' => 'yt-game'])
        </div>
    @endif

    <script>
        // Scores of the chord game, kept only in this browser: { songId: [{ level, score, right, answered, accuracy, blocks, at }] }.
        const GAME_HISTORY_KEY = 'chord-game-history';
        const GAME_PREFS_KEY = 'chord-game-prefs';
        function readJson(key, fallback) {
            try { return JSON.parse(localStorage.getItem(key) || 'null') ?? fallback; } catch (e) { return fallback; }
        }
        function writeJson(key, value) {
            try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* storage unavailable: not kept */ }
        }
        const starsFor = (accuracy) => (accuracy >= 95 ? 3 : accuracy >= 80 ? 2 : accuracy >= 60 ? 1 : 0);

        function gamePicker(songs) {
            const history = readJson(GAME_HISTORY_KEY, {});
            return {
                search: '',
                get filtered() {
                    const term = this.search.trim().toLowerCase();
                    return term ? songs.filter(song => `${song.title} ${song.artist ?? ''}`.toLowerCase().includes(term)) : songs;
                },
                // The best game of the song in this browser (any level).
                best(id) {
                    const games = history[id] || [];
                    if (!games.length) return null;
                    const accuracy = Math.max(...games.map(game => game.accuracy));
                    return { accuracy, stars: starsFor(accuracy) };
                },
            };
        }

        function toSeconds(value) {
            if (typeof value === 'number' && Number.isFinite(value) && value >= 0) return value;
            if (typeof value !== 'string' || !/^\d+(:\d{1,2}){0,2}(\.\d+)?$/.test(value.trim())) return null;
            return value.trim().split(':').reduce((total, part) => total * 60 + Number(part), 0);
        }

        // Chord sheet -> lines of the game [{ label, start, units: [{ chord, text, g }] }], g numbering every chord in order.
        function gameSheet(sections) {
            let number = 0;
            const lines = [];
            (sections || []).filter(section => section.jump !== 'start').forEach(section => {
                const label = section.label || String(section.section ?? '').replaceAll('_', ' ');
                (section.lines || []).forEach(raw => {
                    const text = String(raw ?? '');
                    if (/^\s*\{/.test(text)) return; // comments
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
                    units.forEach(unit => { unit.g = unit.chord === null || unit.chord === ChordTransposer.NO_CHORD ? null : number++; });
                    // Lyrics without chords stay too: a chord can go on over several lines.
                    if (units.some(unit => unit.g !== null || unit.text.trim() !== '')) lines.push({ label, start: toSeconds(section.start), units, index: lines.length });
                });
            });
            return lines;
        }

        function chordGame(data) {
            const song = data.song;
            const audio = song.audio_url ? new Audio(song.audio_url) : null;
            if (audio) audio.preload = 'auto';
            const lines = gameSheet(song.chord_sheet);
            const sheetChords = [];
            const lineOf = [];
            lines.forEach((line, index) => line.units.forEach(unit => {
                if (unit.g !== null) { sheetChords[unit.g] = unit.chord; lineOf[unit.g] = index; }
            }));
            const order = sheetChords.map((_, g) => g);
            const shuffled = (list) => list.map(item => [Math.random(), item]).sort((a, b) => a[0] - b[0]).map(pair => pair[1]);
            const originalKey = song.original_key || '';
            const wantedKey = new URLSearchParams(location.search).get('key');

            return withYoutubeMini({
                lines,
                prefs: { level: 'easy', pauseOnMiss: false, author: '', ...readJson(GAME_PREFS_KEY, {}) },
                key: wantedKey && ChordTransposer.parseKey(wantedKey) ? wantedKey : originalKey,
                // 'start' (the card before playing), 'play' or 'end'.
                stage: 'start',
                answers: {},
                question: null,
                score: 0,
                streak: 0,
                bestStreak: 0,
                flash: null,
                flashTimer: null,
                shaking: false,
                pop: null,
                banner: null,
                menu: false,
                result: null,
                report: { open: false, kind: '', note: '', author: '', sending: false, g: null },
                toast: '',

                init() {
                    this.report.author = this.prefs.author || '';
                    if (audio) {
                        audio.addEventListener('play', () => { this.playing = true; });
                        audio.addEventListener('pause', () => { this.playing = false; });
                    } else {
                        this.$nextTick(() => this.initVideo('yt-game'));
                    }
                    // Another key: the buttons change names, the question too.
                    this.$watch('key', () => { if (this.question) this.ask(this.question.g); });
                    // Another level: the question asked again with its number of buttons.
                    this.$watch('prefs.level', () => { if (this.question) this.ask(this.question.g); });
                    this.restart();
                },

                // ---- Key ----
                get keyOptions() {
                    const original = ChordTransposer.parseKey(originalKey);
                    const keys = data.keys.map(pair => (original?.minor ? pair.minor : pair.major));
                    return originalKey && !keys.includes(originalKey) ? [originalKey, ...keys] : keys;
                },
                keyLabel(option) {
                    const pair = data.keys.find(item => item.major === option || item.minor === option);
                    const label = pair ? pair.label : option;
                    return option === originalKey ? `${label} (${@js(__('original'))})` : label;
                },
                chordName(chord) { return ChordTransposer.transposeChord(chord, originalKey, this.key); },

                // ---- The chords and the buttons ----
                get total() { return order.length; },
                // A chord without its tensions or bass: the triad ("C#m7(9)", "C#m5+" -> "C#m"; "G/B" -> "G"; "Bm7(b5)" -> "B°").
                simple(name) {
                    const match = /^([A-G](?:##|bb|#|b)?)(.*?)(?:\/.*)?$/.exec(String(name).trim());
                    if (!match) return name;
                    const [, root, quality] = match;
                    if (/^(dim|°|º)/.test(quality) || /^m7?\(?b5\)?/.test(quality) || /^ø/.test(quality)) return `${root}°`;
                    if (/^(aug|\+)/.test(quality)) return `${root}+`;
                    if (/^m(?!aj)/.test(quality) || /^min/.test(quality)) return `${root}m`;
                    return root;
                },
                // The key's harmonic field (triads; in a minor key also its major V), in the current key.
                get field() {
                    const minor = !!ChordTransposer.parseKey(this.key)?.minor;
                    const base = minor ? ['Am', 'B°', 'C', 'Dm', 'Em', 'F', 'G', 'E'] : ['C', 'Dm', 'Em', 'F', 'G', 'Am', 'B°'];
                    return base.map(chord => this.simple(ChordTransposer.transposeChord(chord, minor ? 'Am' : 'C', this.key)));
                },
                // The song's chords, as triads.
                get songChords() { return [...new Set(order.map(g => this.simple(this.chordName(sheetChords[g]))))]; },
                // The buttons: the harmonic field and any other chord of the song (borrowed ones), from the key's first
                // degree up; each keeps its color and place.
                get chords() {
                    const keyPc = ChordTransposer.parseKey(this.key)?.pc ?? 0;
                    const degree = (name) => {
                        const root = /^([A-G])(##|bb|#|b)?/.exec(name);
                        const pc = root ? ChordTransposer.parseKey(root[1] + (root[2] ?? ''))?.pc : null;
                        return pc === null || pc === undefined ? 99 : (pc - keyPc + 12) % 12;
                    };
                    return [...new Set([...this.field, ...this.songChords])]
                        .sort((a, b) => degree(a) - degree(b) || a.length - b.length || a.localeCompare(b));
                },
                // Easy: 3 buttons; medium: 5; hard: all (up to 9).
                get optionCount() { return { easy: 3, medium: 5 }[this.prefs.level] ?? 9; },
                get points() { return { easy: 50, medium: 100 }[this.prefs.level] ?? 150; },
                // Roots of the key's scale (from the harmonic field), to put a bass on the same degree in another chord.
                get scale() { return this.field.slice(0, 7).map(chord => chord.replace(/(m|°|\+)$/, '')); },
                // The degree (semitones above the key) of a chord's root.
                degree(name) {
                    const keyPc = ChordTransposer.parseKey(this.key)?.pc ?? 0;
                    const root = /^([A-G])(##|bb|#|b)?/.exec(name);
                    const pc = root ? ChordTransposer.parseKey(root[1] + (root[2] ?? ''))?.pc : null;
                    return pc === null || pc === undefined ? 99 : (pc - keyPc + 12) % 12;
                },
                // The chord asked "dressed" on another triad: the same tensions and the bass on the same degree
                // ("D/F#" on "C" -> "C/E"; "C#m7(9)" on "A" -> "A7(9)"); null when it does not fit (tensions on a dim chord).
                shape(chord, triad) {
                    const match = /^([A-G](?:##|bb|#|b)?)(.*?)(?:\/([A-G](?:##|bb|#|b)?))?$/.exec(chord);
                    if (!match) return null;
                    const [, root, rest, bass] = match;
                    const quality = this.simple(chord).slice(root.length);
                    const tension = quality === 'm' ? rest.replace(/^(min|m(?!aj))/, '')
                        : quality === '°' ? '' : quality === '+' ? rest.replace(/^(aug|\+)/, '') : rest;
                    const targetRoot = triad.replace(/(m|°|\+)$/, '');
                    const targetQuality = triad.slice(targetRoot.length);
                    let name;
                    const seventh = /^(7M|maj7|7)(.*)$/.exec(tension);
                    if (seventh) {
                        // A seventh chord: each degree with its own seventh (in G: G7M, Am7, Bm7, C7M, D7, Em7, F#m7(b5)).
                        const kind = this.seventhOf(triad);
                        if (kind.includes('b5') && seventh[2]) return null;
                        name = targetRoot + kind + seventh[2];
                    } else if (targetQuality === '°' && tension) return null;
                    else if (/^(4|sus)/.test(tension)) name = targetRoot + tension;
                    else name = targetRoot + targetQuality + tension;
                    if (bass) {
                        const scale = this.scale;
                        const [from, to, at] = [scale.indexOf(root), scale.indexOf(bass), scale.indexOf(targetRoot)];
                        const targetBass = from >= 0 && to >= 0 && at >= 0
                            ? scale[(at + to - from + 14) % 7]
                            : ChordTransposer.transposeChord(bass, root, targetRoot);
                        if (targetBass && targetBass !== targetRoot) name += `/${targetBass}`;
                    }
                    return name;
                },
                // The seventh of a triad of the key: by its degree (major key: 7M m7 m7 7M 7 m7 m7(b5); minor: m7 m7(b5) 7M m7
                // m7 7M 7, its major V: 7), or by its quality for a chord from outside the key.
                seventhOf(triad) {
                    const minor = !!ChordTransposer.parseKey(this.key)?.minor;
                    const index = this.field.indexOf(triad);
                    if (index >= 0) return (minor ? ['m7', 'm7(b5)', '7M', 'm7', 'm7', '7M', '7', '7'] : ['7M', 'm7', 'm7', '7M', '7', 'm7', 'm7(b5)'])[index];
                    return triad.endsWith('m') ? 'm7' : triad.endsWith('°') ? 'm7(b5)' : '7';
                },
                // The chord asked as written (tensions and bass) and the others in the same shape on other degrees: the
                // song's own chords first, then the rest of the field; each root once.
                ask(g) {
                    const correct = this.chordName(sheetChords[g]);
                    const correctRoot = this.simple(correct).replace(/(m|°|\+)$/, '');
                    const rootOf = (triad) => triad.replace(/(m|°|\+)$/, '');
                    const targets = (list) => shuffled(list.filter(triad => rootOf(triad) !== correctRoot));
                    const seen = new Set([correctRoot]);
                    const others = [];
                    for (const triad of [...targets(this.songChords), ...targets(this.field)]) {
                        const option = this.shape(correct, triad);
                        if (!option || seen.has(rootOf(triad)) || option === correct) continue;
                        seen.add(rootOf(triad));
                        others.push(option);
                    }
                    const options = [correct, ...others.slice(0, this.optionCount - 1)]
                        .sort((a, b) => this.degree(a) - this.degree(b) || a.length - b.length || a.localeCompare(b));
                    this.question = { g, correct, options };
                },
                get padColumns() {
                    const count = (this.question ? this.question.options : this.chords).length;
                    return count <= 4 ? Math.max(1, count) : count <= 6 || count === 9 ? 3 : 4;
                },
                // One color per degree of the key (I red, IV green…), whatever the chord's tensions or bass.
                padColor(option) {
                    const colors = ['#ef4444', '#f97316', '#f59e0b', '#22c55e', '#14b8a6', '#3b82f6', '#6366f1', '#a855f7', '#ec4899'];
                    const root = this.simple(option).replace(/(m|°|\+)$/, '');
                    const index = this.scale.indexOf(root);
                    return colors[index >= 0 ? index : 7 + (this.degree(option) % 2)];
                },

                // ---- Playing ----
                answer(option) {
                    if (!this.question) return;
                    const { g, correct } = this.question;
                    const right = option === correct;
                    this.answers = { ...this.answers, [g]: { right, chosen: option } };
                    if (right) {
                        this.streak++;
                        this.bestStreak = Math.max(this.bestStreak, this.streak);
                        const won = this.points * this.multiplier;
                        this.score += won;
                        this.feedback('is-right', `+${won}`);
                        if (this.streak % 10 === 0) {
                            this.banner = null;
                            this.$nextTick(() => { this.banner = { text: `🔥 COMBO ${this.streak}!`, id: Date.now() }; });
                        }
                    } else {
                        this.streak = 0;
                        this.feedback('is-wrong', `${@js(__('It was'))} ${correct}`);
                        if (this.prefs.pauseOnMiss && this.playing) this.togglePlay();
                    }
                    this.flash = { right: correct, wrong: right ? null : option };
                    clearTimeout(this.flashTimer);
                    this.flashTimer = setTimeout(() => { this.flash = null; }, right ? 350 : 900);
                    const next = order.find(n => n > g && !this.answers[n]);
                    this.question = null;
                    if (next !== undefined) this.ask(next);
                    else setTimeout(() => this.finish(), 700);
                },
                // Every 5 right in a row, the points multiply (up to 4 times).
                get multiplier() { return Math.min(4, 1 + Math.floor(this.streak / 5)); },
                feedback(kind, text) {
                    this.pop = null;
                    this.$nextTick(() => { this.pop = { kind, text, id: Date.now() }; });
                    if (kind === 'is-wrong') {
                        this.shaking = false;
                        this.$nextTick(() => { this.shaking = true; setTimeout(() => { this.shaking = false; }, 420); });
                    }
                    try { navigator.vibrate?.(kind === 'is-right' ? 12 : [40, 40, 60]); } catch (e) { /* no vibration */ }
                },
                // Lost, or the song repeats a part the chord sheet writes once: go on from this chord (again).
                jumpTo(g) {
                    this.answers = Object.fromEntries(Object.entries(this.answers).filter(([n]) => Number(n) < g));
                    this.streak = 0;
                    if (this.stage === 'end') this.stage = 'play';
                    this.ask(g);
                },
                get lineIndex() { return this.question ? lineOf[this.question.g] : Math.max(0, lines.length - 1); },
                // From the line of the chord just answered (the one playing now) to the line of the chord asked, and the
                // next line; at most 6 lines.
                get visibleLines() {
                    const current = this.lineIndex;
                    const answered = this.question ? Object.keys(this.answers).map(Number).filter(g => g < this.question.g) : [];
                    const from = Math.max(current - 4, answered.length ? lineOf[Math.max(...answered)] : current);
                    return lines.slice(from, current + 2).map(line => ({ ...line, role: line.index < current ? 'past' : line.index === current ? 'current' : 'next' }));
                },
                get sectionLabel() { return lines[this.lineIndex]?.label || ''; },
                get sectionList() {
                    const list = [];
                    lines.forEach(line => {
                        const first = line.units.find(unit => unit.g !== null);
                        if (first && (!list.length || list[list.length - 1].label !== line.label)) list.push({ label: line.label, first: first.g, start: line.start });
                    });
                    return list;
                },
                // The part being played: the last one starting at or before the chord asked.
                get currentPart() {
                    const g = this.question?.g;
                    if (g === undefined) return null;
                    return [...this.sectionList].reverse().find(item => item.first <= g) ?? null;
                },
                // The game goes back (or forward) to the part's first chord; the music to the part's start, when known.
                goToPart(item) {
                    if (!item) return;
                    this.jumpTo(item.first);
                    if (this.hasPlayer && item.start !== null) {
                        this.seek(item.start);
                        if (this.stage === 'start') this.stage = 'play';
                    }
                },
                formatTime(seconds) {
                    const total = Math.max(0, Math.round(seconds || 0));
                    return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
                },
                // The previous / next line with a chord.
                lineJump(step) {
                    let index = this.lineIndex + step;
                    while (lines[index] && !lines[index].units.some(unit => unit.g !== null)) index += step;
                    const first = lines[index]?.units.find(unit => unit.g !== null);
                    if (first) this.jumpTo(first.g);
                },
                slotText(unit) {
                    if (unit.g === null) return '';
                    return this.answers[unit.g] ? this.chordName(unit.chord) : '?';
                },
                slotClass(unit) {
                    if (unit.g === null) return 'is-empty';
                    const answer = this.answers[unit.g];
                    if (answer) return answer.right ? 'is-right' : 'is-wrong';
                    return this.question?.g === unit.g ? 'is-hidden is-current' : 'is-hidden';
                },
                get answeredCount() { return Object.keys(this.answers).length; },
                get rightCount() { return Object.values(this.answers).filter(answer => answer.right).length; },
                get progress() { return this.total ? Math.round(this.answeredCount * 100 / this.total) : 0; },
                get accuracy() { return this.answeredCount ? Math.round(this.rightCount * 100 / this.answeredCount) : 0; },
                get stars() { return starsFor(this.accuracy); },
                get verdict() { return [@js(__('Keep practicing!')), @js(__('Good!')), @js(__('Great job!')), @js(__('Perfect!'))][this.stars]; },

                start() {
                    this.stage = 'play';
                    if (this.hasPlayer && !this.playing) this.togglePlay();
                },
                restart(again = false) {
                    this.answers = {};
                    this.score = 0;
                    this.streak = 0;
                    this.bestStreak = 0;
                    this.flash = null;
                    this.pop = null;
                    this.banner = null;
                    this.menu = false;
                    this.result = null;
                    this.stage = 'start';
                    // Again: the song back to its start, stopped until "Start".
                    if (again && audio) { audio.pause(); audio.currentTime = 0; }
                    else if (again && this.videoId && this.playerReady) {
                        this.seekVideo(0);
                        setTimeout(() => { if (this.playing) this.toggleVideo(); }, 400);
                    }
                    this.question = null;
                    if (order.length) this.ask(order[0]);
                },
                setLevel(level) { this.prefs.level = level; this.savePrefs(); },
                savePrefs() { writeJson(GAME_PREFS_KEY, this.prefs); },

                // ---- The end: kept in this browser and compared with the earlier games ----
                // Answers of this game in each block (its label): { right, answered }.
                get blockStats() {
                    const stats = {};
                    lines.forEach(line => line.units.forEach(unit => {
                        const answer = unit.g === null ? null : this.answers[unit.g];
                        if (!answer) return;
                        const block = stats[line.label] ??= { right: 0, answered: 0 };
                        block.answered++;
                        if (answer.right) block.right++;
                    }));
                    return stats;
                },
                finish() {
                    this.stage = 'end';
                    this.question = null;
                    if (this.playing) this.togglePlay();
                    if (!this.answeredCount) return;
                    const history = readJson(GAME_HISTORY_KEY, {});
                    const earlier = history[song.id] || [];
                    const sameLevel = earlier.filter(game => game.level === this.prefs.level);
                    const missed = (blocks) => Object.keys(blocks || {}).filter(label => blocks[label].right < blocks[label].answered);
                    const missedBefore = new Set(earlier.flatMap(game => missed(game.blocks)));
                    const blocks = this.blockStats;
                    this.result = {
                        record: sameLevel.length > 0 && this.score > Math.max(...sameLevel.map(game => game.score)),
                        average: sameLevel.length ? Math.round(sameLevel.reduce((sum, game) => sum + game.accuracy, 0) / sameLevel.length) : null,
                        againBlocks: missed(blocks).filter(label => missedBefore.has(label)),
                    };
                    history[song.id] = [...earlier, {
                        level: this.prefs.level, score: this.score, right: this.rightCount, answered: this.answeredCount,
                        accuracy: this.accuracy, best_streak: this.bestStreak, blocks, at: new Date().toISOString(),
                    }].slice(-50);
                    writeJson(GAME_HISTORY_KEY, history);
                },
                // This game's right answers against the average of the earlier ones (same level), e.g. "↑ 6%".
                get trend() {
                    if (!this.result || this.result.average === null) return null;
                    const diff = this.accuracy - this.result.average;
                    if (diff === 0) return { text: '= ' + @js(__('average')), kind: '' };
                    return { text: `${diff > 0 ? '↑' : '↓'} ${Math.abs(diff)}%`, kind: diff > 0 ? 'is-good' : 'is-bad' };
                },
                // The (up to) 3 blocks to practice: those missed again first, then the most missed.
                get practiceBlocks() {
                    const again = this.result?.againBlocks ?? [];
                    return Object.entries(this.blockStats)
                        .map(([label, block]) => ({ label, misses: block.answered - block.right, again: again.includes(label) }))
                        .filter(block => block.misses > 0)
                        .sort((a, b) => (b.again - a.again) || (b.misses - a.misses))
                        .slice(0, 3);
                },
                // A new round from that block (and the music there, when the block has its time).
                trainBlock(label) {
                    const line = lines.find(item => item.label === label && item.units.some(unit => unit.g !== null));
                    const first = line?.units.find(unit => unit.g !== null);
                    if (!first) return;
                    this.restart();
                    this.stage = 'play';
                    this.jumpTo(first.g);
                    if (this.hasPlayer && line.start !== null) this.seek(line.start);
                },

                // ---- Report a problem (the place: the block, the line and the chord asked) ----
                openReport() {
                    if (this.playing) this.togglePlay();
                    this.report = { ...this.report, open: true, kind: '', note: '', sending: false, g: this.question?.g ?? null };
                },
                get reportLine() { return this.report.g === null ? null : lines[lineOf[this.report.g]]; },
                get reportPlace() {
                    const line = this.reportLine;
                    if (!line) return song.title;
                    const lyrics = line.units.map(unit => unit.text).join('').trim();
                    return [line.label, lyrics ? `“${lyrics}”` : null, this.chordName(sheetChords[this.report.g])].filter(Boolean).join(' · ');
                },
                async sendReport() {
                    if (!this.report.kind) return;
                    this.report.sending = true;
                    this.prefs.author = this.report.author.trim();
                    this.savePrefs();
                    const line = this.reportLine;
                    try {
                        const response = await fetch(@js(route('site.game.report', $song['id'] ?? 0)), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' },
                            body: JSON.stringify({
                                kind: this.report.kind, note: this.report.note, author: this.report.author,
                                block: line?.label ?? null,
                                line: line ? line.units.map(unit => (unit.chord ? `[${unit.chord}]` : '') + unit.text).join('').trim() : null,
                                chord: this.report.g === null ? null : sheetChords[this.report.g],
                            }),
                        });
                        this.report.open = false;
                        this.showToast(response.ok ? @js(__('Thank you! We will check it.')) : @js(__('It was not sent. Try again later.')));
                    } catch (e) {
                        this.showToast(@js(__('It was not sent. Try again later.')));
                    }
                    this.report.sending = false;
                },
                showToast(text) {
                    this.toast = text;
                    setTimeout(() => { this.toast = ''; }, 2600);
                },

                // ---- Player: the song's MP3, or its YouTube video ----
                get hasPlayer() { return !!audio || !!this.videoId; },
                togglePlay() {
                    if (audio) return audio.paused ? audio.play() : audio.pause();
                    this.toggleVideo();
                },
                seek(time) {
                    if (!audio) return this.seekVideo(time);
                    audio.currentTime = time;
                    audio.play();
                },

                // 1-9 answer; Enter or Space starts; Escape closes the report.
                onKey(event) {
                    if (event.target.closest?.('input, textarea, select')) return;
                    if (event.key === 'Escape' && this.report.open) { this.report.open = false; return; }
                    if (this.stage === 'start' && (event.key === 'Enter' || event.code === 'Space')) { event.preventDefault(); return this.start(); }
                    if (this.question && /^[1-9]$/.test(event.key)) {
                        const option = this.question.options[Number(event.key) - 1];
                        if (option) this.answer(option);
                    }
                },
            }, audio ? null : song.youtube_url);
        }
    </script>
</body>

</html>
