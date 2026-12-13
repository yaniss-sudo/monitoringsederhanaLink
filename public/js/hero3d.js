/* AXEN — hero 3D (three.js).
   Bola, ponsel, koin, dan cakram bergaya referensi oranye-hitam yang melayang pelan,
   merespons kursor/sentuhan dan scroll. Ringan: berhenti saat tidak terlihat,
   hormati "kurangi gerak", dan otomatis turun kualitas bila perangkat lambat. */

const hero = document.getElementById('hero3d');
const canvas = document.getElementById('hero3d-canvas');

if (hero && canvas) {
    start().catch((err) => {
        console.warn('[hero3d] dinonaktifkan:', err && err.message ? err.message : err);
        hero.classList.add('hero3d--nogl');
    });
}

async function start() {
    const probe = document.createElement('canvas');
    if (!(probe.getContext('webgl2') || probe.getContext('webgl'))) throw new Error('WebGL tidak tersedia');

    const THREE = await import('three');
    const { RoomEnvironment } = await import('three/addons/environments/RoomEnvironment.js');
    const { RoundedBoxGeometry } = await import('three/addons/geometries/RoundedBoxGeometry.js');

    const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const coarse = matchMedia('(pointer: coarse)').matches;

    // Font untuk teks di dalam tekstur (jangan menunggu lebih dari 0,8 dtk)
    try {
        await Promise.race([document.fonts.load("800 200px Montserrat"), new Promise((r) => setTimeout(r, 800))]);
    } catch (_) { /* pakai font cadangan */ }

    /* ---------- Renderer, scene, kamera ---------- */
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
    renderer.setClearColor(0x000000, 0);
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;

    const scene = new THREE.Scene();
    const pmrem = new THREE.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;

    const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 100);
    camera.position.set(0, 0, 15);

    const key = new THREE.DirectionalLight(0xffdcb4, 2.4);
    key.position.set(-5, 6, 8);
    const rim = new THREE.DirectionalLight(0xff8a3d, 1.5);
    rim.position.set(6, -2, -4);
    scene.add(key, rim, new THREE.AmbientLight(0xffe6d0, 0.35));

    const world = new THREE.Group();   // seluruh komposisi (digeser/diskalakan sesuai layar)
    scene.add(world);

    // Bidang berujung membulat (layar ponsel) dengan UV 0..1 agar tekstur pas
    function roundedPlane(w, h, r) {
        const x = -w / 2, y = -h / 2, sh = new THREE.Shape();
        sh.moveTo(x + r, y);
        sh.lineTo(x + w - r, y); sh.absarc(x + w - r, y + r, r, -Math.PI / 2, 0, false);
        sh.lineTo(x + w, y + h - r); sh.absarc(x + w - r, y + h - r, r, 0, Math.PI / 2, false);
        sh.lineTo(x + r, y + h); sh.absarc(x + r, y + h - r, r, Math.PI / 2, Math.PI, false);
        sh.lineTo(x, y + r); sh.absarc(x + r, y + r, r, Math.PI, Math.PI * 1.5, false);
        const g = new THREE.ShapeGeometry(sh, 10), pos = g.attributes.position, uv = g.attributes.uv;
        for (let i = 0; i < pos.count; i++) uv.setXY(i, (pos.getX(i) - x) / w, (pos.getY(i) - y) / h);
        return g;
    }

    /* ---------- Tekstur kanvas ---------- */
    const rand = mulberry32(7);
    function tex(w, h, draw) {
        const c = document.createElement('canvas');
        c.width = w; c.height = h;
        draw(c.getContext('2d'), w, h);
        const t = new THREE.CanvasTexture(c);
        t.colorSpace = THREE.SRGBColorSpace;
        t.anisotropy = 4;
        return t;
    }
    function wifiGlyph(g, cx, cy, s, grad) {
        g.strokeStyle = grad; g.fillStyle = grad; g.lineCap = 'round';
        g.lineWidth = s * 0.3;
        [0.55, 1.05, 1.55].forEach((k) => {
            g.beginPath(); g.arc(cx, cy, s * k, Math.PI * 1.22, Math.PI * 1.78); g.stroke();
        });
        g.beginPath(); g.arc(cx, cy, s * 0.17, 0, Math.PI * 2); g.fill();
    }
    const gold = (g, x0, y0, x1, y1) => {
        const l = g.createLinearGradient(x0, y0, x1, y1);
        l.addColorStop(0, '#ffc98a'); l.addColorStop(1, '#e0661c');
        return l;
    };

    const texWifi = tex(1024, 512, (g, W, H) => {
        g.fillStyle = '#171310'; g.fillRect(0, 0, W, H);
        wifiGlyph(g, W * 0.25, H * 0.5 + 62, 62, gold(g, W * 0.2, H * 0.2, W * 0.3, H * 0.7));
    });
    const texWood = tex(512, 512, (g, W, H) => {
        const cols = ['#e3a35f', '#f0c288', '#c77a35', '#b8692b', '#f3cf9c'];
        let y = 0;
        while (y < H) {
            const th = 10 + rand() * 38;
            g.fillStyle = cols[(rand() * cols.length) | 0]; g.fillRect(0, y, W, th + 1);
            y += th;
        }
        g.globalAlpha = 0.18;
        for (let i = 0; i < 60; i++) { g.fillStyle = rand() > .5 ? '#5a2a0c' : '#fff1da'; g.fillRect(0, rand() * H, W, 1 + rand() * 2); }
        g.globalAlpha = 1;
    });
    const texPercent = tex(1024, 512, (g, W, H) => {
        g.fillStyle = '#f6eee5'; g.fillRect(0, 0, W, H);
        g.fillStyle = gold(g, W * 0.2, H * 0.25, W * 0.3, H * 0.8);
        g.font = "800 230px Montserrat, 'Segoe UI', Arial, sans-serif";
        g.textAlign = 'center'; g.textBaseline = 'middle';
        g.fillText('%', W * 0.25, H * 0.53);
    });
    const texCoin = tex(512, 512, (g, W, H) => {
        g.fillStyle = '#171310'; g.fillRect(0, 0, W, H);
        g.strokeStyle = gold(g, 0, 0, W, H); g.lineWidth = 12;
        g.beginPath(); g.arc(W / 2, H / 2, 218, 0, Math.PI * 2); g.stroke();
        g.lineWidth = 4; g.beginPath(); g.arc(W / 2, H / 2, 190, 0, Math.PI * 2); g.stroke();
        g.fillStyle = gold(g, 120, 120, 400, 400);
        g.font = "800 170px Montserrat, 'Segoe UI', Arial, sans-serif";
        g.textAlign = 'center'; g.textBaseline = 'middle';
        g.fillText('Rp', W / 2, H / 2 + 8);
    });
    texCoin.center.set(0.5, 0.5); texCoin.rotation = Math.PI / 2;
    const texScreen = tex(640, 1280, (g, W, H) => {
        const l = g.createLinearGradient(0, 0, W, H);
        l.addColorStop(0, '#fbe1b3'); l.addColorStop(0.5, '#f0c283'); l.addColorStop(1, '#c98440');
        g.fillStyle = l; g.fillRect(0, 0, W, H);
        g.fillStyle = 'rgba(255,255,255,.26)';              // pantulan diagonal
        g.beginPath(); g.moveTo(W * 0.35, 0); g.lineTo(W * 0.78, 0); g.lineTo(W * 0.1, H); g.lineTo(-W * 0.3, H); g.closePath(); g.fill();
        g.globalAlpha = 0.5;
        wifiGlyph(g, W / 2, H * 0.52 + 70, 78, '#8f4a17');
        g.globalAlpha = 1;
    });
    const texGlow = tex(256, 256, (g, W, H) => {
        const r = g.createRadialGradient(W / 2, H / 2, 0, W / 2, H / 2, W / 2);
        r.addColorStop(0, 'rgba(255,255,255,1)'); r.addColorStop(0.45, 'rgba(255,255,255,.55)'); r.addColorStop(1, 'rgba(255,255,255,0)');
        g.fillStyle = r; g.fillRect(0, 0, W, H);
    });

    /* ---------- Material ---------- */
    const black = new THREE.MeshPhysicalMaterial({ color: 0x15110f, roughness: 0.3, metalness: 0.1, clearcoat: 1, clearcoatRoughness: 0.2 });
    const blackSoft = new THREE.MeshPhysicalMaterial({ color: 0x120e0c, roughness: 0.62, metalness: 0.05, clearcoat: 0.25, clearcoatRoughness: 0.5, envMapIntensity: 0.55 });
    const orange = new THREE.MeshPhysicalMaterial({ color: 0xdd742a, roughness: 0.32, clearcoat: 0.6, clearcoatRoughness: 0.3 });
    const matWifi = new THREE.MeshPhysicalMaterial({ map: texWifi, roughness: 0.28, clearcoat: 1, clearcoatRoughness: 0.18 });
    const matWood = new THREE.MeshPhysicalMaterial({ map: texWood, roughness: 0.5, clearcoat: 0.35 });
    const matPercent = new THREE.MeshPhysicalMaterial({ map: texPercent, roughness: 0.4, clearcoat: 0.5 });
    const matCoin = [black, new THREE.MeshPhysicalMaterial({ map: texCoin, roughness: 0.3, clearcoat: 1 }), black];

    /* ---------- Objek ---------- */
    const items = [];
    function add(mesh, o) {
        mesh.position.set(o.x, o.y, o.z);
        if (o.rot) mesh.rotation.set(o.rot[0], o.rot[1], o.rot[2]);
        mesh.userData = Object.assign({
            bx: o.x, by: o.y, bz: o.z, br: mesh.rotation.clone(),
            phase: rand() * 6.28, amp: 0.16, speed: 0.55, spin: [0, 0, 0], sway: 0, depth: o.z, delay: items.length * 0.09, scale: o.scale || 1
        }, o.anim || {});
        mesh.scale.setScalar(0.0001);
        world.add(mesh);
        items.push(mesh);
        return mesh;
    }
    const sphere = (r, m) => new THREE.Mesh(new THREE.SphereGeometry(r, 64, 48), m);
    const disc = (r, h, m) => new THREE.Mesh(new THREE.CylinderGeometry(r, r, h, 72, 1), m);

    // Ponsel
    const phone = new THREE.Group();
    phone.add(new THREE.Mesh(new RoundedBoxGeometry(1.5, 3.0, 0.17, 6, 0.2), black));
    const screen = new THREE.Mesh(roundedPlane(1.34, 2.84, 0.14), new THREE.MeshBasicMaterial({ map: texScreen, toneMapped: false }));
    screen.position.z = 0.09;
    const island = new THREE.Mesh(new RoundedBoxGeometry(0.46, 0.1, 0.02, 3, 0.045), black);
    island.position.set(0, 1.28, 0.1);
    phone.add(screen, island);
    add(phone, { x: -0.6, y: 0, z: 0, rot: [0.1, 0.5, 0.3], scale: 1.25, anim: { amp: 0.2, speed: 0.45, sway: 0.1 } });

    // Bola
    add(sphere(0.8, matWifi), { x: 1.55, y: 1.1, z: 1.5, rot: [0, 0.2, 0], anim: { amp: 0.2, speed: 0.6, sway: 0.35 } });
    add(sphere(1.0, matWood), { x: 3.35, y: 1.55, z: 0.3, rot: [0.2, 0, 0.1], anim: { amp: 0.22, speed: 0.5, spin: [0, 0.12, 0] } });
    add(sphere(0.78, matPercent), { x: 1.65, y: -2.2, z: 1.7, rot: [0, 0, 0], anim: { amp: 0.18, speed: 0.7, sway: 0.3 } });
    add(sphere(0.5, black), { x: 4.7, y: 0.25, z: 1.0, anim: { amp: 0.25, speed: 0.8 } });
    add(sphere(0.34, black), { x: -3.5, y: 1.9, z: 1.6, anim: { amp: 0.28, speed: 0.9 } });
    add(sphere(0.48, matWood), { x: -3.9, y: -0.9, z: 1.2, anim: { amp: 0.22, speed: 0.7, spin: [0.1, 0.14, 0] } });
    add(sphere(0.62, black), { x: -2.2, y: -2.6, z: 0.9, anim: { amp: 0.2, speed: 0.55 } });

    // Cakram / panggung
    const plat = new THREE.Group();
    plat.add(disc(2.5, 0.55, blackSoft));
    const platRing = disc(2.54, 0.07, orange); platRing.position.y = -0.2; plat.add(platRing);
    add(plat, { x: 3.7, y: -1.35, z: -0.6, rot: [0.5, 0, -0.2], anim: { amp: 0.14, speed: 0.4, spin: [0, 0.06, 0] } });

    const platL = new THREE.Group();
    platL.add(disc(2.8, 0.5, blackSoft));
    const ringL = disc(2.84, 0.06, orange); ringL.position.y = 0.2; platL.add(ringL);
    add(platL, { x: -4.6, y: -3.1, z: -1.2, rot: [0.45, 0, 0.25], anim: { amp: 0.12, speed: 0.35, spin: [0, -0.05, 0] } });

    const coin = new THREE.Mesh(new THREE.CylinderGeometry(0.95, 0.95, 0.24, 72), matCoin);
    add(coin, { x: 4.9, y: -3.1, z: 0.6, rot: [1.2, 0, 0.45], anim: { amp: 0.16, speed: 0.6, sway: 0.18 } });

    // Bokeh latar (bola kabur seperti di referensi)
    [[-1.2, 2.9, -4, 2.6, 0xffd2a0, 0.34], [2.2, 2.4, -3.5, 2.0, 0xffe2c0, 0.28], [4.4, -0.4, -4, 2.8, 0xff9a52, 0.3],
     [-4.6, 0.6, -3.5, 2.2, 0xffc48a, 0.26], [0.6, -3.2, -4, 2.4, 0xffb070, 0.26]].forEach(([x, y, z, s, c, o], i) => {
        const sp = new THREE.Sprite(new THREE.SpriteMaterial({ map: texGlow, color: c, transparent: true, opacity: o, depthWrite: false }));
        add(sp, { x, y, z, scale: s, anim: { amp: 0.3, speed: 0.3 + i * 0.05 } });
    });

    /* ---------- Tata letak responsif ---------- */
    const view = { w: 1, h: 1 };
    function layout() {
        // 1 unit dunia = view.h / VIS_H px (kamera fov 30 pada jarak 15)
        const VIS_H = 2 * 15 * Math.tan(THREE.MathUtils.degToRad(15));
        const ppu = view.h / VIS_H;
        const hr = hero.getBoundingClientRect();
        const cr = hero.querySelector('.hero3d-copy').getBoundingClientRect();
        const SPAN_W = 10.9, SPAN_H = 7.7, CX = 0.45, CY = -0.45;     // ukuran & titik tengah komposisi
        let s, ox, oy;
        if (view.w / view.h >= 1.0 && cr.left - hr.left > view.w * 0.4) {
            // Desktop/tablet lebar: komposisi di kiri teks
            const freePx = Math.max(220, cr.left - hr.left - 28);
            s = Math.min(0.95, freePx / ppu / SPAN_W, (view.h * 0.92) / ppu / SPAN_H);
            ox = (freePx / 2 - view.w / 2) / ppu;
            oy = 0.25;
        } else {
            // Portrait: komposisi di atas teks
            const freeH = Math.max(200, cr.top - hr.top - 12);
            s = Math.min(0.62, freeH / ppu / SPAN_H);
            ox = -0.45;
            oy = (view.h / 2 - freeH / 2) / ppu;
        }
        world.scale.setScalar(s);
        world.position.set(ox - CX * s, oy - CY * s, 0);
    }
    let dpr = Math.min(window.devicePixelRatio || 1, coarse ? 1.5 : 2);
    function resize() {
        const r = hero.getBoundingClientRect();
        view.w = Math.max(1, Math.round(r.width)); view.h = Math.max(1, Math.round(r.height));
        renderer.setPixelRatio(dpr);
        renderer.setSize(view.w, view.h, false);
        camera.aspect = view.w / view.h;
        camera.updateProjectionMatrix();
        layout();
        if (!running) draw(performance.now() / 1000, 0);
    }

    /* ---------- Interaksi ---------- */
    const ptr = { tx: 0, ty: 0, x: 0, y: 0 };
    if (!reduceMotion) {
        hero.addEventListener('pointermove', (e) => {
            const r = hero.getBoundingClientRect();
            ptr.tx = ((e.clientX - r.left) / r.width - 0.5) * 2;
            ptr.ty = ((e.clientY - r.top) / r.height - 0.5) * 2;
        }, { passive: true });
        hero.addEventListener('pointerleave', () => { ptr.tx = 0; ptr.ty = 0; });
    }

    /* ---------- Loop ---------- */
    const t0 = performance.now() / 1000;
    let last = t0, running = false, raf = 0, slow = 0, frames = 0, ready = false;
    const ease = (x) => 1 - Math.pow(1 - x, 3);
    const back = (x) => { const c1 = 1.5, c3 = c1 + 1; return 1 + c3 * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2); };

    function draw(now, dt) {
        const t = reduceMotion ? 9 : now - t0;
        const k = Math.min(1, dt * 3.2);
        ptr.x += (ptr.tx - ptr.x) * k; ptr.y += (ptr.ty - ptr.y) * k;
        const sy = Math.min(window.scrollY, 900);

        world.rotation.y = ptr.x * 0.16 + sy * 0.00045;
        world.rotation.x = -ptr.y * 0.08;

        for (const m of items) {
            const u = m.userData;
            const p = reduceMotion ? 1 : Math.min(1, Math.max(0, (t - 0.15 - u.delay) / 1.3));
            const s = u.scale * (p >= 1 ? 1 : Math.max(0.0001, back(p)));
            m.scale.setScalar(s);
            const f = t * u.speed + u.phase;
            m.position.set(
                u.bx + ptr.x * u.depth * 0.09 + Math.cos(f * 0.8) * u.amp * 0.5,
                u.by + Math.sin(f) * u.amp - sy * 0.0007 * (1 + u.depth * 0.25),
                u.bz
            );
            m.rotation.set(
                u.br.x + u.spin[0] * t + Math.sin(f * 0.7) * 0.05,
                u.br.y + u.spin[1] * t + (u.sway ? Math.sin(f * 0.6) * u.sway : 0),
                u.br.z + u.spin[2] * t + Math.cos(f * 0.5) * 0.04
            );
        }
        renderer.render(scene, camera);
    }

    function frame() {
        if (!running) return;
        raf = requestAnimationFrame(frame);
        const now = performance.now() / 1000;
        const dt = Math.min(0.05, now - last); last = now;
        draw(now, dt);
        if (!ready) { ready = true; hero.classList.add('is-ready'); }
        // Turunkan kualitas otomatis kalau perangkat lambat
        if (++frames > 40 && dt > 0.034) slow++; else if (slow > 0) slow--;
        if (slow > 45 && dpr > 1) { dpr = 1; slow = 0; resize(); }
    }
    function play() { if (running || reduceMotion) return; running = true; last = performance.now() / 1000; raf = requestAnimationFrame(frame); }
    function pause() { running = false; cancelAnimationFrame(raf); }

    new ResizeObserver(resize).observe(hero);
    resize();
    draw(t0, 0);
    hero.classList.add('is-ready');            // kerangka pertama langsung tampil (juga untuk mode kurangi-gerak)
    ready = true;

    if (!reduceMotion) {
        let inView = true;
        new IntersectionObserver((es) => { inView = es[0].isIntersecting; (inView && !document.hidden) ? play() : pause(); }, { threshold: 0 }).observe(hero);
        document.addEventListener('visibilitychange', () => { (inView && !document.hidden) ? play() : pause(); });
        play();
    }

    canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); pause(); hero.classList.add('hero3d--nogl'); });
    window.__hero3d = { THREE, scene, camera, renderer, world, items };   // memudahkan debugging di konsol
}

/* ---------- Helper ---------- */
function mulberry32(a) {
    return function () {
        a |= 0; a = (a + 0x6D2B79F5) | 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}
