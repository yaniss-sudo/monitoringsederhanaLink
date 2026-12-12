document.addEventListener('DOMContentLoaded', function () {
    // Toggle lihat / sembunyikan kata sandi
    var toggleBtn = document.getElementById('toggle-pwd');
    var pwdInput = document.getElementById('password');
    if (toggleBtn && pwdInput) {
        toggleBtn.addEventListener('click', function () {
            var isHidden = pwdInput.type === 'password';
            pwdInput.type = isHidden ? 'text' : 'password';
            toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    }

    // Cegah double-submit saat login
    var form = document.getElementById('admin-login-form');
    var submitBtn = document.getElementById('login-submit-btn');
    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="al-spin" aria-hidden="true"></span><span>Memverifikasi...</span>';
        });
    }

    // Animasi Galaksi Spiral Interaktif (HTML5 Canvas)
    var canvas = document.getElementById('galaxy-canvas');
    if (!canvas || !canvas.getContext) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    var ctx = canvas.getContext('2d');
    var width = 0;
    var height = 0;
    var dpr = Math.min(window.devicePixelRatio || 1, 2);

    var mouseX = 0;
    var mouseY = 0;
    var targetMouseX = 0;
    var targetMouseY = 0;

    var palette = [
        'rgba(100, 181, 255, ', // Biru AXEN
        'rgba(56, 189, 248, ',  // Cyan elektrik
        'rgba(147, 197, 253, ', // Biru muda
        'rgba(224, 242, 254, ', // Putih bintang
        'rgba(99, 102, 241, '   // Indigo nebula
    ];

    var spiralStars = [];
    var bgStars = [];
    var ARMS = 4;

    function resize() {
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        initStars();
    }

    function initStars() {
        spiralStars = [];
        bgStars = [];

        var maxRadius = Math.max(width, height) * 0.62;
        var spiralCount = width < 640 ? 220 : 380;
        var bgCount = width < 640 ? 70 : 130;

        for (var i = 0; i < spiralCount; i++) {
            var arm = i % ARMS;
            var distRatio = Math.pow(Math.random(), 1.35);
            var radius = 24 + distRatio * maxRadius;
            var spinAngle = distRatio * 4.4;
            var armAngle = (arm / ARMS) * Math.PI * 2;
            var scatter = (Math.random() - 0.5) * (0.42 + distRatio * 0.55);

            spiralStars.push({
                angle: armAngle + spinAngle + scatter,
                radius: radius,
                size: 0.7 + Math.random() * 1.65,
                speed: 0.00055 + (1 - distRatio) * 0.00075,
                color: palette[Math.floor(Math.random() * palette.length)],
                alpha: 0.35 + Math.random() * 0.6,
                twinkleSpeed: 0.015 + Math.random() * 0.025,
                twinklePhase: Math.random() * Math.PI * 2
            });
        }

        for (var j = 0; j < bgCount; j++) {
            bgStars.push({
                x: Math.random() * width,
                y: Math.random() * height,
                size: 0.5 + Math.random() * 1.2,
                alpha: 0.15 + Math.random() * 0.45,
                twinkleSpeed: 0.01 + Math.random() * 0.02,
                twinklePhase: Math.random() * Math.PI * 2
            });
        }
    }

    window.addEventListener('mousemove', function (e) {
        targetMouseX = (e.clientX / width - 0.5) * 28;
        targetMouseY = (e.clientY / height - 0.5) * 28;
    });

    window.addEventListener('resize', resize);
    resize();

    function render() {
        ctx.clearRect(0, 0, width, height);

        mouseX += (targetMouseX - mouseX) * 0.05;
        mouseY += (targetMouseY - mouseY) * 0.05;

        var cx = width * 0.5 + mouseX;
        var cy = height * 0.5 + mouseY;

        // Cahaya inti galaksi (nebula lembut)
        var coreGrad = ctx.createRadialGradient(cx, cy, 4, cx, cy, Math.min(width, height) * 0.42);
        coreGrad.addColorStop(0, 'rgba(100, 181, 255, 0.22)');
        coreGrad.addColorStop(0.35, 'rgba(22, 133, 255, 0.09)');
        coreGrad.addColorStop(1, 'rgba(5, 11, 24, 0)');
        ctx.fillStyle = coreGrad;
        ctx.fillRect(0, 0, width, height);

        // Bintang latar jauh
        for (var j = 0; j < bgStars.length; j++) {
            var b = bgStars[j];
            b.twinklePhase += b.twinkleSpeed;
            var bAlpha = b.alpha * (0.65 + 0.35 * Math.sin(b.twinklePhase));
            ctx.beginPath();
            ctx.arc(b.x + mouseX * 0.3, b.y + mouseY * 0.3, b.size, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(191, 219, 254, ' + bAlpha.toFixed(3) + ')';
            ctx.fill();
        }

        // Lengan spiral galaksi berputar
        for (var i = 0; i < spiralStars.length; i++) {
            var s = spiralStars[i];
            s.angle += s.speed;
            s.twinklePhase += s.twinkleSpeed;

            var x = cx + Math.cos(s.angle) * s.radius;
            var y = cy + Math.sin(s.angle) * (s.radius * 0.68); // Perspektif elips

            if (x < -10 || x > width + 10 || y < -10 || y > height + 10) continue;

            var alpha = s.alpha * (0.6 + 0.4 * Math.sin(s.twinklePhase));
            ctx.beginPath();
            ctx.arc(x, y, s.size, 0, Math.PI * 2);
            ctx.fillStyle = s.color + alpha.toFixed(3) + ')';
            ctx.fill();
        }

        requestAnimationFrame(render);
    }

    requestAnimationFrame(render);
});
