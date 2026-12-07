{{-- Falling snow behind the page's content. --}}
<canvas id="snow" style="position: fixed; inset: 0; width: 100vw; height: 100vh; pointer-events: none; z-index: 0;"></canvas>
<script>
(() => {
    const snow = document.getElementById('snow');
    const ctx = snow.getContext('2d');
    const flakes = Array.from({ length: 140 }, () => ({ x: Math.random(), y: Math.random(), r: 1 + Math.random() * 3, speed: 0.02 + Math.random() * 0.05, drift: Math.random() * Math.PI * 2 }));
    let last = performance.now();
    function tick(now) {
        const dt = Math.min((now - last) / 1000, 0.1);
        last = now;
        const w = (snow.width = innerWidth * devicePixelRatio), h = (snow.height = innerHeight * devicePixelRatio);
        ctx.fillStyle = 'rgba(255,255,255,.8)';
        for (const f of flakes) {
            f.y += f.speed * dt * (0.5 + f.r / 4);
            f.drift += dt;
            if (f.y > 1.02) { f.y = -0.02; f.x = Math.random(); }
            ctx.beginPath();
            ctx.arc((f.x + Math.sin(f.drift) * 0.01) * w, f.y * h, f.r * devicePixelRatio, 0, Math.PI * 2);
            ctx.fill();
        }
        requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
})();
</script>
