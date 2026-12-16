document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('signalCanvas');
    const countdownEl = document.getElementById('countdownTimer');
    let seconds = 60;

    if (countdownEl) {
        const timer = setInterval(() => {
            seconds--;
            if (seconds <= 0) {
                clearInterval(timer);
                countdownEl.textContent = 'SIAP';
            } else {
                countdownEl.textContent = `${seconds}s`;
            }
        }, 1000);
    }

    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    let waves = [];

    function resize() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }

    window.addEventListener('resize', resize);
    resize();

    setInterval(() => {
        const orb = document.querySelector('.timer-orb');
        if (!orb) return;
        const rect = orb.getBoundingClientRect();
        waves.push({
            x: rect.left + rect.width / 2,
            y: rect.top + rect.height / 2,
            r: rect.width * 0.45,
            alpha: 0.25,
            speed: 1.1
        });
    }, 1800);

    window.addEventListener('click', (e) => {
        waves.push({
            x: e.clientX,
            y: e.clientY,
            r: 8,
            alpha: 0.45,
            speed: 2.2
        });
    });

    function animate() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        for (let i = waves.length - 1; i >= 0; i--) {
            const w = waves[i];
            ctx.beginPath();
            ctx.arc(w.x, w.y, w.r, 0, Math.PI * 2);
            ctx.strokeStyle = `rgba(253, 232, 215, ${w.alpha})`;
            ctx.lineWidth = 1.5;
            ctx.stroke();

            w.r += w.speed;
            w.alpha -= 0.004;

            if (w.alpha <= 0) {
                waves.splice(i, 1);
            }
        }

        requestAnimationFrame(animate);
    }

    animate();
});
