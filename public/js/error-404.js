document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('rippleCanvas');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    let ripples = [];

    function resize() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }

    window.addEventListener('resize', resize);
    resize();

    window.addEventListener('mousemove', (e) => {
        if (Math.random() > 0.72) {
            ripples.push({ x: e.clientX, y: e.clientY, r: 4, alpha: 0.35 });
        }
    });

    window.addEventListener('click', (e) => {
        ripples.push({ x: e.clientX, y: e.clientY, r: 6, alpha: 0.65 });
    });

    function animate() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        for (let i = ripples.length - 1; i >= 0; i--) {
            const p = ripples[i];
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.strokeStyle = `rgba(244, 162, 97, ${p.alpha})`;
            ctx.lineWidth = 1.5;
            ctx.stroke();

            p.r += 1.6;
            p.alpha -= 0.008;

            if (p.alpha <= 0) {
                ripples.splice(i, 1);
            }
        }

        requestAnimationFrame(animate);
    }

    animate();
});
