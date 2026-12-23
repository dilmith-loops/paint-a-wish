<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0E2A1F">
<title>Page Not Found · Paint a Wish</title>
<link rel="icon" href="{{ asset('admin-assets/icon.svg') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;700;800;900&family=Caveat:wght@600&display=swap" rel="stylesheet">
<style>
  :root {
    --pine: #0E2A1F;
    --pine2: #17402E;
    --gold: #E8B84A;
    --gold-lt: #F7DC8E;
    --red: #C8102E;
    --cream: #FFF8EC;
    --ap: linear-gradient(90deg, #F7941D, #ED1C24 45%, #92278F 85%, #E8B84A);
  }

  * { box-sizing: border-box; }

  html, body {
    margin: 0;
    min-height: 100%;
  }

  body {
    font-family: 'Nunito', system-ui, -apple-system, 'Segoe UI', sans-serif;
    color: var(--cream);
    background:
      radial-gradient(circle at 50% 24%, rgba(47, 128, 91, 0.42), transparent 52%),
      radial-gradient(circle at 18% 82%, rgba(232, 184, 74, 0.12), transparent 44%),
      radial-gradient(circle at 84% 78%, rgba(200, 16, 46, 0.16), transparent 42%),
      linear-gradient(180deg, #133829 0%, var(--pine) 55%, #071610 100%);
    min-height: 100svh;
    display: grid;
    place-items: center;
    overflow: hidden;
    position: relative;
    padding: 24px;
  }

  canvas#snow {
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 1;
  }

  /* Soft glowing bokeh orbs */
  .orb {
    position: fixed;
    border-radius: 50%;
    filter: blur(55px);
    opacity: 0.28;
    pointer-events: none;
    z-index: 0;
    animation: drift 14s ease-in-out infinite alternate;
  }
  .orb.o1 { width: 280px; height: 280px; background: #E8B84A; top: -80px; left: -60px; animation-duration: 16s; }
  .orb.o2 { width: 320px; height: 320px; background: #C8102E; bottom: -110px; right: -80px; animation-duration: 18s; animation-delay: -4s; }
  .orb.o3 { width: 220px; height: 220px; background: #2F805B; top: 45%; right: 12%; animation-duration: 13s; animation-delay: -2s; }

  @keyframes drift {
    from { transform: translate(0, 0) scale(1); }
    to { transform: translate(28px, -22px) scale(1.12); }
  }

  /* Floating paint-swatch gift tags */
  .swatches {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: 2;
  }
  .tag {
    position: absolute;
    width: 48px;
    padding: 5px 5px 10px;
    border-radius: 5px;
    background: linear-gradient(170deg, #fff, #efe8dc);
    box-shadow: 0 12px 26px rgba(0, 0, 0, 0.35);
    transform-origin: 50% -18px;
    opacity: 0.85;
    animation: sway var(--dur, 6s) ease-in-out infinite alternate;
  }
  .tag::before {
    content: "";
    position: absolute;
    left: 50%;
    top: -18px;
    width: 1.5px;
    height: 20px;
    background: linear-gradient(var(--gold-lt), rgba(232, 184, 74, 0.35));
    transform: translateX(-50%);
  }
  .tag::after {
    content: "";
    position: absolute;
    left: 50%;
    top: 4px;
    width: 5px;
    height: 5px;
    margin-left: -2.5px;
    border-radius: 50%;
    background: var(--pine);
  }
  .tag i {
    display: block;
    height: 38px;
    border-radius: 3px;
    margin-top: 6px;
    background: var(--c);
    box-shadow: inset 0 -8px 14px rgba(0, 0, 0, 0.12);
  }
  .tag.t1 { left: 8%; top: 14%; --c: #C8102E; --r: -10deg; --dur: 5.4s; }
  .tag.t2 { right: 9%; top: 12%; --c: #E8B84A; --r: 9deg; --dur: 6.2s; animation-delay: -1.5s; }
  .tag.t3 { left: 13%; bottom: 16%; --c: #2F805B; --r: 8deg; --dur: 7s; animation-delay: -2.6s; }
  .tag.t4 { right: 12%; bottom: 18%; --c: #92278F; --r: -9deg; --dur: 5.8s; animation-delay: -0.8s; }
  .tag.t5 { left: 4%; top: 52%; --c: #F7941D; --r: -14deg; --dur: 6.6s; animation-delay: -3.2s; }
  .tag.t6 { right: 4%; top: 50%; --c: #1E7FB8; --r: 12deg; --dur: 6.0s; animation-delay: -2.1s; }

  @keyframes sway {
    from { transform: rotate(var(--r, -8deg)) translateY(0); }
    to { transform: rotate(calc(var(--r, 8deg) * -1)) translateY(10px); }
  }

  /* Main card */
  .wrap {
    position: relative;
    z-index: 4;
    max-width: 520px;
    width: 100%;
    text-align: center;
    padding: 40px 28px 34px;
    border-radius: 26px;
    background: rgba(14, 42, 31, 0.62);
    border: 1px solid rgba(232, 184, 74, 0.28);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    box-shadow:
      0 26px 70px rgba(0, 0, 0, 0.45),
      inset 0 1px 0 rgba(255, 248, 236, 0.14);
    animation: rise .8s cubic-bezier(.2, 1.15, .3, 1) both;
  }

  @keyframes rise {
    from { opacity: 0; transform: translateY(26px) scale(0.96); }
    to { opacity: 1; transform: translateY(0) scale(1); }
  }

  .eyebrow {
    font-family: 'Caveat', cursive;
    font-size: 26px;
    color: var(--gold-lt);
    letter-spacing: 0.3px;
    margin-bottom: 6px;
    opacity: 0.95;
  }

  /* 404 hero with swinging ornament */
  .code {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin: 4px 0 12px;
    user-select: none;
  }
  .digit {
    font-size: clamp(72px, 16vw, 112px);
    font-weight: 900;
    line-height: 1;
    background: linear-gradient(180deg, #FFF8EC 0%, #F7DC8E 52%, #E8B84A 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    filter: drop-shadow(0 8px 20px rgba(0, 0, 0, 0.35));
    animation: floatDigit 4.2s ease-in-out infinite;
  }
  .digit:last-child { animation-delay: -2.1s; }

  @keyframes floatDigit {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-6px); }
  }

  .ornament {
    position: relative;
    width: clamp(68px, 15vw, 96px);
    height: clamp(68px, 15vw, 96px);
    border-radius: 50%;
    cursor: pointer;
    transform-origin: 50% -26px;
    animation: swing 3.4s ease-in-out infinite;
    background:
      radial-gradient(circle at 32% 28%, rgba(255, 255, 255, 0.55), transparent 34%),
      radial-gradient(circle at 50% 65%, #9B0A22 0%, #C8102E 52%, #F1563F 100%);
    box-shadow:
      0 14px 30px rgba(0, 0, 0, 0.42),
      0 0 28px rgba(232, 184, 74, 0.32),
      inset 0 -8px 16px rgba(0, 0, 0, 0.25);
    transition: transform 0.25s ease;
  }
  .ornament::before {
    content: "";
    position: absolute;
    left: 50%;
    top: -11px;
    width: 24px;
    height: 14px;
    margin-left: -12px;
    border-radius: 4px 4px 2px 2px;
    background: linear-gradient(90deg, #b88a28, #F7DC8E, #b88a28);
  }
  .ornament::after {
    content: "";
    position: absolute;
    left: 50%;
    top: -32px;
    width: 2px;
    height: 22px;
    margin-left: -1px;
    background: linear-gradient(transparent, var(--gold-lt));
  }
  .ornament svg {
    position: absolute;
    inset: 22%;
    width: 56%;
    height: 56%;
    filter: drop-shadow(0 0 6px rgba(247, 220, 142, 0.8));
    animation: pulseStar 2.2s ease-in-out infinite;
  }

  @keyframes swing {
    0%, 100% { transform: rotate(-7deg); }
    50% { transform: rotate(7deg); }
  }
  @keyframes pulseStar {
    0%, 100% { transform: scale(1); opacity: 0.92; }
    50% { transform: scale(1.16) rotate(12deg); opacity: 1; }
  }

  /* Animated spectrum brush bar */
  .brush-track {
    position: relative;
    height: 5px;
    width: 150px;
    margin: 0 auto 20px;
    border-radius: 99px;
    background: rgba(255, 248, 236, 0.14);
    overflow: hidden;
  }
  .brush-stroke {
    position: absolute;
    inset: 0;
    border-radius: 99px;
    background: var(--ap);
    background-size: 200% 100%;
    animation: paintSweep 3.2s ease-in-out infinite;
  }
  @keyframes paintSweep {
    0% { transform: translateX(-100%); background-position: 0% 50%; }
    45% { transform: translateX(0%); background-position: 100% 50%; }
    65% { transform: translateX(0%); background-position: 100% 50%; }
    100% { transform: translateX(100%); background-position: 0% 50%; }
  }

  h1 {
    font-size: clamp(22px, 5vw, 28px);
    font-weight: 800;
    margin: 0 0 10px;
    line-height: 1.25;
  }

  p {
    margin: 0 auto 26px;
    max-width: 360px;
    font-size: 15px;
    line-height: 1.6;
    color: rgba(255, 248, 236, 0.78);
  }

  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 13px 28px;
    border-radius: 999px;
    text-decoration: none;
    font-weight: 800;
    font-size: 15px;
    color: #1A1710;
    background: linear-gradient(135deg, #F7DC8E 0%, #E8B84A 100%);
    box-shadow: 0 10px 28px rgba(232, 184, 74, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.6);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 34px rgba(232, 184, 74, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.7);
  }
  .btn:active {
    transform: translateY(0);
  }

  @media (max-width: 640px) {
    .tag { width: 38px; padding: 4px 4px 8px; }
    .tag i { height: 28px; }
    .tag.t5, .tag.t6 { display: none; }
    .wrap { padding: 34px 20px 28px; }
  }

  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
      animation: none !important;
      transition: none !important;
    }
  }
</style>
</head>
<body>
  <div class="orb o1"></div>
  <div class="orb o2"></div>
  <div class="orb o3"></div>

  <div class="swatches" aria-hidden="true">
    <div class="tag t1"><i></i></div>
    <div class="tag t2"><i></i></div>
    <div class="tag t3"><i></i></div>
    <div class="tag t4"><i></i></div>
    <div class="tag t5"><i></i></div>
    <div class="tag t6"><i></i></div>
  </div>

  <canvas id="snow" aria-hidden="true"></canvas>

  <main class="wrap">
    <div class="eyebrow">Oops, a stray splash of paint!</div>

    <div class="code" aria-label="Error 404">
      <span class="digit">4</span>
      <span class="ornament" id="ornament" title="Tap for sparkles" role="button" tabindex="0" aria-label="Sparkle ornament">
        <svg viewBox="0 0 24 24" fill="#F7DC8E" aria-hidden="true">
          <path d="M12 2.2l2.6 5.9 6.4.6-4.8 4.2 1.4 6.3L12 16l-5.6 3.2 1.4-6.3L3 8.7l6.4-.6L12 2.2z"/>
        </svg>
      </span>
      <span class="digit">4</span>
    </div>

    <div class="brush-track" aria-hidden="true"><div class="brush-stroke"></div></div>

    <h1>This page drifted off the tree</h1>
    <p>The link you opened doesn&rsquo;t exist or isn&rsquo;t available right now. Let&rsquo;s get you back to painting Christmas wishes.</p>

    <a href="{{ url('/') }}" class="btn">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/>
      </svg>
      Back to Paint a Wish
    </a>
  </main>

<script>
(() => {
  const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const canvas = document.getElementById('snow');
  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const palette = ['#FFF8EC', '#F7DC8E', '#E8B84A', '#F7941D', '#ED1C24', '#92278F'];
  let w = 0, h = 0, dpr = 1;
  const flakes = [];
  const sparks = [];

  function resize() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = window.innerWidth;
    h = window.innerHeight;
    canvas.width = w * dpr;
    canvas.height = h * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  function makeFlake(randomY) {
    const isGold = Math.random() < 0.28;
    return {
      x: Math.random() * w,
      y: randomY ? Math.random() * h : -10,
      r: isGold ? Math.random() * 2.2 + 1 : Math.random() * 2.8 + 0.8,
      vy: Math.random() * 0.75 + 0.25,
      vx: (Math.random() - 0.5) * 0.45,
      phase: Math.random() * Math.PI * 2,
      a: isGold ? Math.random() * 0.55 + 0.35 : Math.random() * 0.45 + 0.2,
      color: isGold ? '#F7DC8E' : '#FFF8EC',
    };
  }

  function burst(cx, cy) {
    if (reduced) return;
    for (let i = 0; i < 24; i++) {
      const ang = (Math.PI * 2 * i) / 24 + (Math.random() - 0.5) * 0.25;
      const spd = Math.random() * 4 + 2;
      sparks.push({
        x: cx,
        y: cy,
        vx: Math.cos(ang) * spd,
        vy: Math.sin(ang) * spd - 1.2,
        r: Math.random() * 3.5 + 1.5,
        life: 1,
        decay: Math.random() * 0.018 + 0.014,
        color: palette[Math.floor(Math.random() * palette.length)],
      });
    }
  }

  resize();
  const count = Math.min(Math.max(Math.floor(w / 18), 36), 85);
  for (let i = 0; i < count; i++) flakes.push(makeFlake(true));

  window.addEventListener('resize', resize);

  const ornament = document.getElementById('ornament');
  function triggerOrnament() {
    const rect = ornament.getBoundingClientRect();
    burst(rect.left + rect.width / 2, rect.top + rect.height / 2);
  }
  ornament.addEventListener('click', triggerOrnament);
  ornament.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      triggerOrnament();
    }
  });

  if (reduced) {
    flakes.forEach((f) => {
      ctx.globalAlpha = f.a;
      ctx.fillStyle = f.color;
      ctx.beginPath();
      ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
      ctx.fill();
    });
    return;
  }

  let t = 0;
  function frame() {
    t += 0.016;
    ctx.clearRect(0, 0, w, h);

    for (let i = 0; i < flakes.length; i++) {
      const f = flakes[i];
      f.y += f.vy;
      f.x += f.vx + Math.sin(t * 1.1 + f.phase) * 0.28;
      if (f.y > h + 10) flakes[i] = makeFlake(false);
      if (f.x < -10) f.x = w + 10;
      if (f.x > w + 10) f.x = -10;

      ctx.globalAlpha = f.a * (0.72 + Math.sin(t * 2.4 + f.phase) * 0.28);
      ctx.fillStyle = f.color;
      ctx.beginPath();
      ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
      ctx.fill();
    }

    for (let i = sparks.length - 1; i >= 0; i--) {
      const s = sparks[i];
      s.x += s.vx;
      s.y += s.vy;
      s.vy += 0.09;
      s.vx *= 0.98;
      s.life -= s.decay;
      if (s.life <= 0) {
        sparks.splice(i, 1);
        continue;
      }
      ctx.globalAlpha = s.life;
      ctx.fillStyle = s.color;
      ctx.beginPath();
      ctx.arc(s.x, s.y, s.r * s.life, 0, Math.PI * 2);
      ctx.fill();
    }

    ctx.globalAlpha = 1;
    requestAnimationFrame(frame);
  }
  requestAnimationFrame(frame);
})();
</script>
</body>
</html>
