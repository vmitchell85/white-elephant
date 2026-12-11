@extends('layouts.app')

@section('title', $state['name'])

@section('content')
<style>
    .tv { height: 100vh; box-sizing: border-box; padding: calc(70px + 1vw) 2.2vw 2.2vw; display: grid; grid-template-columns: minmax(0, 1fr) 26%; grid-template-rows: minmax(0, 1fr); gap: 2vw; font-size: 1.25vw; overflow: hidden; }
    .now { background: var(--color-cranberry-500); border: .25em solid var(--color-pine-950); box-shadow: .45em .45em 0 var(--color-pine-950); border-radius: 1em; padding: 1em 1.6em; margin-bottom: 1.2em; }
    .now .l { font-weight: 900; letter-spacing: .1em; text-transform: uppercase; font-size: .9em; }
    .now .p { font-weight: 500; font-size: 1.15em; }
    .now .n { font-family: var(--font-display); font-size: 3.4em; line-height: 1.1; -webkit-text-stroke: .06em var(--color-pine-950); paint-order: stroke fill; text-shadow: .07em .07em 0 var(--color-pine-950); }
    .chain { background: var(--color-gold-400); color: var(--color-pine-950); border: .2em solid var(--color-pine-950); border-radius: .8em; padding: .7em 1.2em; margin-bottom: 1.2em; font-weight: 700; }
    .grid { display: grid; height: 100%; grid-template-columns: repeat(var(--cols, 4), minmax(0, 1fr)); grid-template-rows: repeat(var(--rows, 3), minmax(0, 1fr)); gap: .8em; font-size: var(--scale, 1em); }
    .g { background: var(--color-cream); color: var(--color-pine-950); border: .2em solid var(--color-pine-950); box-shadow: .3em .3em 0 var(--color-pine-950); border-radius: .8em; padding: .8em 1em; min-height: 0; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; gap: .5em; }
    .g .t { font-family: var(--font-display); font-size: 1.6em; line-height: 1.15; flex: 1 1 auto; min-height: 0; overflow: hidden; overflow-wrap: anywhere; }
    .g .foot { flex-shrink: 0; }
    .g .foot { display: flex; justify-content: space-between; align-items: baseline; gap: .6em; }
    .g .h { opacity: .75; font-size: .95em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .dots { letter-spacing: .15em; white-space: nowrap; color: var(--color-cranberry-500); }
    .empty { grid-column: 1 / -1; padding: 2em; text-align: center; font-size: 2em; opacity: .5; }
    .side { display: flex; flex-direction: column; gap: 1.2em; min-height: 0; overflow: hidden; }
    .side > * { flex-shrink: 0; }
    .card { background: var(--color-cream); color: var(--color-pine-950); border: .2em solid var(--color-pine-950); box-shadow: .35em .35em 0 var(--color-pine-950); border-radius: 1em; padding: 1.1em 1.2em; }
    .card > b { font-family: var(--font-display); font-weight: 400; font-size: 1.3em; }
    .row { display: flex; justify-content: space-between; gap: 1em; padding: .4em 0; border-bottom: .12em dashed rgb(11 22 17 / .2); font-weight: 500; }
    .tv { position: relative; z-index: 1; }
    .cloud { display: flex; flex-wrap: wrap; justify-content: center; align-content: center; align-items: center; gap: .1em .6em; height: 100%; overflow: hidden; line-height: 1.1; text-align: center; }
    .cloud span { font-family: var(--font-display); white-space: nowrap; -webkit-text-stroke: .04em var(--color-pine-950); paint-order: stroke fill; text-shadow: .05em .05em 0 var(--color-pine-950); }
    .main { display: flex; flex-direction: column; min-height: 0; min-width: 0; }
    .main .fill { flex: 1; min-height: 0; }
    .tv.cloud-only { grid-template-columns: minmax(0, 1fr); }
    .tv.cloud-only .cloud-full { height: 100%; min-height: 0; min-width: 0; }
    .qr-small { display: flex; align-items: center; gap: .8em; padding: .8em; }
    .qr-small img { width: 34%; background: #fff; padding: .3em; border-radius: .3em; }
    .qr-small div { font-weight: 500; font-size: .85em; word-break: break-all; }
    .tv.lobby { grid-template-columns: minmax(0, 1fr); }
    .lobby-wrap { height: 100%; display: flex; align-items: center; justify-content: center; gap: 6vw; }
    .lobby-qr { height: 72vh; aspect-ratio: 1; background: #fff; padding: 1.5vh; border: .3em solid var(--color-pine-950); box-shadow: .6em .6em 0 var(--color-pine-950); border-radius: 1.2em; box-sizing: border-box; }
    .lobby-info { text-align: center; color: var(--color-snow); }
    .lobby-info .title, .lobby-info .count { font-family: var(--font-display); line-height: 1.05; -webkit-text-stroke: .06em var(--color-pine-950); paint-order: stroke fill; text-shadow: .07em .07em 0 var(--color-pine-950); }
    .lobby-info .title { font-size: 4.2em; }
    .lobby-info .scan { font-size: 2.2em; font-weight: 700; margin-top: .4em; }
    .lobby-info .url { font-size: 1.6em; font-weight: 500; word-break: break-all; }
    .lobby-info .count { font-size: 10em; line-height: 1; margin-top: .15em; color: var(--color-gold-400); }
    .lobby-info .joined { font-size: 2.4em; font-weight: 700; }
    .poll .q { font-family: var(--font-display); font-size: 1.15em; line-height: 1.2; margin-bottom: .5em; }
    .poll .opt { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .15em .6em; margin-top: .45em; }
    .poll .opt .bar { grid-column: 1 / -1; height: .6em; border-radius: .3em; background: rgb(11 22 17 / .12); overflow: hidden; }
    .poll .opt .bar div { height: 100%; background: var(--color-cranberry-500); border-radius: .3em; transition: width .4s ease-out; }
    .poll .opt .c { font-weight: 500; font-variant-numeric: tabular-nums; }
    .lobby-info .poll { margin-top: 1.2em; font-size: 1.5em; text-align: left; min-width: 18em; color: var(--color-pine-950); }
    .qr { width: 75%; margin: .8em auto; background: #fff; padding: .5em; border-radius: .4em; display: block; }
</style>

@include('partials.stage')
<div class="tv" id="tv"></div>

<script>window.initialState = @json($state);</script>
@endsection

@push('scripts')
<script type="module">
    const tv = document.getElementById('tv');
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const label = (p) => p ? `${p.number ? `#${p.number} ` : ''}${esc(p.name)}` : '';

    /** The host's question with a bar per answer; only sent while the host shows the results. */
    function pollCard(p, extraClass = '') {
        if (!p) return '';
        const total = p.results.reduce((sum, r) => sum + r.votes, 0);
        const pct = (r) => total ? Math.round((r.votes / total) * 100) : 0;
        return `<div class="poll ${extraClass}"><div class="q">${esc(p.question)}</div>${p.results.map((r) => `
            <div class="opt"><span>${esc(r.label)}</span><span class="c">${r.votes} · ${pct(r)}%</span><div class="bar"><div style="width:${pct(r)}%"></div></div></div>`).join('')}
        </div>`;
    }

    let render = function (s) {
        // The grid shows only gifts still in play; locked ones get their own list in the sidebar.
        const active = s.gifts.filter((g) => !g.locked);
        const locked = s.gifts.filter((g) => g.locked);
        const total = active.length;
        const cols = total > 24 ? 7 : total > 18 ? 6 : total > 12 ? 5 : 4;
        const scale = { 4: 1, 5: .9, 6: .8, 7: .72 }[cols];
        // Rows share the height left under the header; at least 3 so a few gifts don't become giant cards.
        const rows = Math.max(3, Math.ceil(total / cols));
        const dots = (n) => '●'.repeat(Math.min(n, s.max_steals)) + '○'.repeat(Math.max(0, s.max_steals - n));
        const head = s.current
            ? `<div class="l">${s.status === 'final_swap' ? 'FINAL SWAP' : 'NOW UP'}</div><div class="n">${label(s.current)}</div>`
            : `<div class="n">${esc(s.name)}</div>`;

        const gifts = active.length ? active.map((g) => `
            <div class="g">
                <div class="t">${esc(g.name)}</div>
                <div class="foot"><span class="dots">${dots(g.steals)}</span><span class="h">${esc(g.holder?.name)}</span></div>
            </div>`).join('') : `<div class="empty">${s.status === 'setup' ? 'Gifts show here once they are opened' : 'No gifts in play yet'}</div>`;

        const lockedCard = locked.length
            ? `<div class="card"><b>🔒 Locked</b>${locked.map((g) => `<div class="row"><span>${esc(g.name)}</span><span style="opacity:.7">${esc(g.holder?.name)}</span></div>`).join('')}</div>`
            : '';

        const next = s.up_next.length
            ? s.up_next.map((p) => `<div class="row"><span>${p.number ? `#${p.number}` : ''}</span><span>${esc(p.name)}</span></div>`).join('')
            : `<div class="row" style="opacity:.6"><span>${s.status === 'setup' ? `${s.player_count} joined so far` : 'Nobody else waiting'}</span></div>`;

        // Word cloud mode: the cloud fills the whole screen and everything else hides.
        tv.classList.toggle('cloud-only', !!s.word_cloud);
        if (s.word_cloud) {
            tv.innerHTML = `<div class="cloud-full">${cloud(s)}</div>`;
            return;
        }

        // Before the game starts: a large QR code and how many people have joined.
        tv.classList.toggle('lobby', s.status === 'setup');
        if (s.status === 'setup') {
            tv.innerHTML = `<div class="lobby-wrap">
                <img class="lobby-qr" src="${esc(s.qr_url)}" alt="Join QR code">
                <div class="lobby-info">
                    <div class="title">${esc(s.name)}</div>
                    <div class="scan">Scan to join</div>
                    <div class="url">${esc(s.join_url.replace(/^https?:\/\//, ''))}</div>
                    <div class="count">${s.player_count}</div>
                    <div class="joined">${s.player_count === 1 ? 'person has' : 'people have'} joined</div>
                    ${pollCard(s.poll, 'card')}
                </div>
            </div>`;
            return;
        }

        // Before the game the QR code is big; once it starts it shrinks to a corner card.
        const joinText = esc(s.join_url.replace(/^https?:\/\//, ''));
        const qr = s.status === 'setup'
            ? `<div class="card" style="text-align:center"><b>Scan to join</b><img class="qr" src="${esc(s.qr_url)}" alt="Join QR code"><div style="opacity:.7;word-break:break-all">${joinText}</div></div>`
            : `<div class="card qr-small"><img src="${esc(s.qr_url)}" alt="Join QR code"><div>Late? Scan to join<br>${joinText}</div></div>`;

        tv.innerHTML = `
            <div class="main">
                <div class="now">${head}<div class="p">${esc(s.prompt)}</div></div>
                ${s.banner ? `<div class="chain">${esc(s.banner)}</div>` : ''}
                <div class="fill"><div class="grid" style="--cols:${cols};--rows:${rows};--scale:${scale}em">${gifts}</div></div>
            </div>
            <div class="side">
                ${pollCard(s.poll, 'card')}
                ${s.show_up_next ? `<div class="card"><b>Up next</b>${next}</div>` : ''}
                ${qr}
                ${lockedCard}
            </div>`;
    }

    const palette = ['var(--color-gold-400)', 'var(--color-snow)', 'var(--color-cranberry-400)', 'var(--color-gold-300)', 'var(--color-cream)'];

    /** Unlocked gifts only; the more a gift has been stolen, the bigger it is. */
    function cloud(s) {
        if (!s.gifts.some((g) => !g.locked)) {
            return '<div class="cloud"><span style="font-size:3em;opacity:.6">No gifts opened yet</span></div>';
        }
        const words = s.gifts.filter((g) => !g.locked).sort((a, b) => ((a.id * 7919) % 13) - ((b.id * 7919) % 13));
        return `<div class="cloud" data-cloud>${words.map((g) => `<span data-weight="${1 + g.steals * 0.45}" style="color:${palette[g.id % palette.length]}">${esc(g.name)}</span>`).join('')}</div>`;
    }

    /** Make the cloud's words as big as possible while still fitting. */
    function fitCloud() {
        const box = tv.querySelector('[data-cloud]');
        if (!box) return;
        const spans = [...box.children];
        let lo = 4, hi = 400;
        for (let i = 0; i < 18; i++) {
            const mid = (lo + hi) / 2;
            spans.forEach((el) => (el.style.fontSize = `${mid * el.dataset.weight}px`));
            const fits = box.scrollHeight <= box.clientHeight && spans.every((el) => el.offsetWidth <= box.clientWidth);
            fits ? (lo = mid) : (hi = mid);
        }
        spans.forEach((el) => (el.style.fontSize = `${lo * el.dataset.weight}px`));
    }

    /** Shrink any gift name that doesn't fit its card until it does. */
    function fitTitles() {
        for (const title of tv.querySelectorAll('.g .t')) {
            title.style.fontSize = '';
            let size = parseFloat(getComputedStyle(title).fontSize);
            while (title.scrollHeight > title.clientHeight + 1 && size > 10) {
                size *= 0.92;
                title.style.fontSize = `${size}px`;
            }
        }
    }

    const originalRender = render;
    render = (s) => { originalRender(s); fitCloud(); fitTitles(); };
    addEventListener('resize', () => { fitCloud(); fitTitles(); });

    render(window.initialState);
    window.onGameUpdated(@json($state['channel']), async () => render(await (await fetch(@json(route('state')), { headers: { Accept: 'application/json' } })).json()));
</script>
@endpush
