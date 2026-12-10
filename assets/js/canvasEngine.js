const WEATHER = [
    { key: 'clear_sky', name: 'Clear Sky', energy: 1, shards: 1, color: '#83d9ec' },
    { key: 'gamma_storm', name: 'Gamma Storm', energy: 2.5, shards: 1, color: '#a6a0ff' },
    { key: 'bifrost_rain', name: 'Bifrost Rain', energy: 1, shards: 3, color: '#d59bff' },
    { key: 'quantum_flare', name: 'Quantum Flare', energy: 5, shards: 5, color: '#ffc977' }
];

const WORLD_COLORS = {
    verdant: ['#63e1d0', '#789bff'],
    ember: ['#ff9b72', '#ffcf77'],
    aether: ['#be9bff', '#73dcff'],
    shattered: ['#ff8daa', '#c4a0ff'],
    eventide: ['#ffca85', '#ff78bb']
};

export class CanvasEngine {
    constructor(canvas, onHarvest, onError) {
        this.canvas = canvas;
        this.context = canvas.getContext('2d');
        this.onHarvest = onHarvest;
        this.onError = onError;
        this.width = 0;
        this.height = 0;
        this.dpr = 1;
        this.time = 0;
        this.nodes = [];
        this.particles = [];
        this.stars = [];
        this.floaters = [];
        this.bursts = [];
        this.squad = [];
        this.worldKey = 'verdant';
        this.running = false;
        this.resizeObserver = new ResizeObserver(() => this.resize());
        this.resizeObserver.observe(canvas);
        this.canvas.addEventListener('pointerdown', event => this.handlePointer(event));
        this.resize();
        this.seedNodes();
        this.seedParticles();
        this.seedStars();
        this.frame = this.frame.bind(this);
        this.running = true;
        requestAnimationFrame(this.frame);
    }

    setWorld(themeKey) {
        this.worldKey = WORLD_COLORS[themeKey] ? themeKey : 'verdant';
    }

    setSquad(heroes) {
        this.squad = Array.isArray(heroes) ? heroes : [];
    }

    activateNearestNode() {
        if (this.nodes.length === 0) return;
        const node = this.nodes.reduce((nearest, current) => {
            return !nearest || current.pulse > nearest.pulse ? current : nearest;
        }, null);
        this.harvestNode(node, node.x, node.y);
    }

    resize() {
        const rect = this.canvas.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        this.dpr = Math.min(window.devicePixelRatio || 1, 2);
        this.width = rect.width;
        this.height = rect.height;
        this.canvas.width = Math.round(this.width * this.dpr);
        this.canvas.height = Math.round(this.height * this.dpr);
        this.context.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);
    }

    seedNodes() {
        this.nodes = Array.from({ length: 7 }, (_, index) => ({
            angle: (Math.PI * 2 * index) / 7 + Math.random() * 0.15,
            orbit: 0.2 + Math.random() * 0.16,
            orbitY: 0.2 + Math.random() * 0.13,
            size: 9 + Math.random() * 8,
            phase: Math.random() * Math.PI * 2,
            pulse: Math.random(),
            x: 0,
            y: 0,
            burst: 0
        }));
    }

    seedParticles() {
        this.particles = Array.from({ length: 54 }, () => ({
            x: Math.random(),
            y: Math.random(),
            speed: 0.008 + Math.random() * 0.028,
            size: 0.5 + Math.random() * 1.5,
            drift: (Math.random() - 0.5) * 0.018,
            alpha: 0.12 + Math.random() * 0.42
        }));
    }

    seedStars() {
        this.stars = Array.from({ length: 95 }, () => ({
            x: Math.random(),
            y: Math.random(),
            size: 0.4 + Math.random() * 1.1,
            phase: Math.random() * Math.PI * 2,
            speed: 0.5 + Math.random() * 1.5
        }));
    }

    frame(timestamp) {
        if (!this.running) return;
        this.time = timestamp / 1000;
        this.draw();
        requestAnimationFrame(this.frame);
    }

    draw() {
        const ctx = this.context;
        const { width, height } = this;
        if (!width || !height) return;
        const [primary, secondary] = WORLD_COLORS[this.worldKey];
        const weather = this.weatherAt(Math.floor(Date.now() / 1000));

        ctx.clearRect(0, 0, width, height);
        const backdrop = ctx.createRadialGradient(width * 0.5, height * 0.48, 0, width * 0.5, height * 0.48, width * 0.72);
        backdrop.addColorStop(0, `${primary}12`);
        backdrop.addColorStop(0.52, '#0b1322');
        backdrop.addColorStop(1, '#080d18');
        ctx.fillStyle = backdrop;
        ctx.fillRect(0, 0, width, height);

        this.drawGrid(ctx, width, height, primary);
        this.drawStars(ctx, width, height);
        this.drawParticles(ctx, weather);
        this.drawOrbits(ctx, width, height, primary, secondary);
        this.drawSquad(ctx, width, height, primary);
        this.drawNodes(ctx, width, height, primary, secondary);
        this.drawBursts(ctx);
        this.drawFloaters(ctx);
        this.drawWeatherOverlay(ctx, width, height, weather);
    }

    drawGrid(ctx, width, height, color) {
        ctx.save();
        ctx.strokeStyle = `${color}0b`;
        ctx.lineWidth = 1;
        const gap = 37;
        for (let x = (this.time * 2) % gap; x < width; x += gap) {
            ctx.beginPath();
            ctx.moveTo(x, 0);
            ctx.lineTo(x - 70, height);
            ctx.stroke();
        }
        ctx.restore();
    }

    drawStars(ctx, width, height) {
        ctx.save();
        for (const star of this.stars) {
            const twinkle = 0.3 + Math.sin(this.time * star.speed + star.phase) * 0.22;
            ctx.globalAlpha = Math.max(0.06, twinkle);
            ctx.fillStyle = '#d7e9ff';
            ctx.beginPath();
            ctx.arc(star.x * width, star.y * height, star.size, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.restore();
    }

    drawParticles(ctx, weather) {
        const storm = weather.key === 'gamma_storm' || weather.key === 'bifrost_rain';
        for (const particle of this.particles) {
            particle.y += particle.speed * (storm ? 2.5 : 0.3);
            particle.x += particle.drift;
            if (particle.y > 1.04 || particle.x < -0.02 || particle.x > 1.02) {
                particle.y = -0.03;
                particle.x = Math.random();
            }
            const x = particle.x * this.width;
            const y = particle.y * this.height;
            ctx.strokeStyle = `${weather.color}${Math.round(particle.alpha * 255).toString(16).padStart(2, '0')}`;
            ctx.lineWidth = particle.size;
            ctx.beginPath();
            ctx.moveTo(x, y);
            ctx.lineTo(x + (storm ? -1 : 0.4), y + (storm ? 8 + particle.size * 5 : 1));
            ctx.stroke();
        }
    }

    drawOrbits(ctx, width, height, primary, secondary) {
        const centerX = width * 0.5;
        const centerY = height * 0.5;
        ctx.save();
        ctx.translate(centerX, centerY);
        ctx.strokeStyle = `${primary}28`;
        ctx.lineWidth = 1;
        for (let index = 0; index < 3; index++) {
            ctx.save();
            ctx.rotate(this.time * (index % 2 ? -0.025 : 0.018) + index);
            ctx.beginPath();
            ctx.ellipse(0, 0, width * (0.18 + index * 0.08), height * (0.13 + index * 0.065), 0.15, 0, Math.PI * 2);
            ctx.stroke();
            ctx.restore();
        }
        const glow = ctx.createRadialGradient(0, 0, 1, 0, 0, Math.min(width, height) * 0.24);
        glow.addColorStop(0, `${secondary}1c`);
        glow.addColorStop(1, `${secondary}00`);
        ctx.fillStyle = glow;
        ctx.beginPath();
        ctx.arc(0, 0, Math.min(width, height) * 0.24, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
    }

    drawSquad(ctx, width, height, color) {
        const units = this.squad.slice(0, 8);
        if (!units.length) return;
        const cx = width * 0.5;
        const cy = height * 0.5;
        const orbitX = width * 0.27;
        const orbitY = height * 0.2;
        units.forEach((unit, index) => {
            const angle = this.time * (0.28 + index * 0.014) + (Math.PI * 2 * index) / units.length;
            const x = cx + Math.cos(angle) * orbitX;
            const y = cy + Math.sin(angle) * orbitY;
            const target = this.nodes[index % this.nodes.length];
            ctx.save();
            ctx.globalAlpha = 0.45;
            ctx.strokeStyle = `${color}99`;
            ctx.lineWidth = 0.7;
            ctx.setLineDash([3, 5]);
            ctx.beginPath();
            ctx.moveTo(x, y);
            ctx.lineTo(target.x, target.y);
            ctx.stroke();
            ctx.setLineDash([]);
            ctx.globalAlpha = 1;
            ctx.translate(x, y);
            ctx.rotate(angle + Math.PI / 2);
            ctx.fillStyle = unit.rarity === 'Legendary' ? '#ffd580' : unit.rarity === 'Epic' ? '#c1a0ff' : color;
            ctx.shadowColor = ctx.fillStyle;
            ctx.shadowBlur = 12;
            ctx.beginPath();
            ctx.moveTo(0, -6);
            ctx.lineTo(4, 5);
            ctx.lineTo(0, 3);
            ctx.lineTo(-4, 5);
            ctx.closePath();
            ctx.fill();
            ctx.restore();
        });
    }

    drawNodes(ctx, width, height, primary, secondary) {
        const cx = width * 0.5;
        const cy = height * 0.5;
        const scale = Math.min(width, height);
        for (let index = 0; index < this.nodes.length; index++) {
            const node = this.nodes[index];
            const angle = node.angle + this.time * (index % 2 ? -0.025 : 0.018);
            node.x = cx + Math.cos(angle) * width * node.orbit;
            node.y = cy + Math.sin(angle) * height * node.orbitY;
            node.pulse = 0.5 + Math.sin(this.time * 1.4 + node.phase) * 0.5;
            node.burst = Math.max(0, node.burst - 0.025);
            const radius = node.size + node.burst * 14;
            const glowRadius = radius * (3.4 + node.pulse * 1.2);
            const glow = ctx.createRadialGradient(node.x, node.y, 0, node.x, node.y, glowRadius);
            glow.addColorStop(0, `${primary}a5`);
            glow.addColorStop(0.25, `${primary}37`);
            glow.addColorStop(1, `${primary}00`);
            ctx.fillStyle = glow;
            ctx.beginPath();
            ctx.arc(node.x, node.y, glowRadius, 0, Math.PI * 2);
            ctx.fill();

            ctx.strokeStyle = `${secondary}${Math.round((0.3 + node.pulse * 0.35) * 255).toString(16).padStart(2, '0')}`;
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.arc(node.x, node.y, radius * (1.4 + node.pulse * 0.18), this.time * 0.3 + node.phase, this.time * 0.3 + node.phase + Math.PI * 1.5);
            ctx.stroke();
            ctx.fillStyle = '#d8fcff';
            ctx.shadowColor = primary;
            ctx.shadowBlur = 14 + node.pulse * 8;
            ctx.beginPath();
            ctx.arc(node.x, node.y, Math.max(3, radius * 0.38), 0, Math.PI * 2);
            ctx.fill();
            ctx.shadowBlur = 0;
            ctx.strokeStyle = `${primary}66`;
            ctx.beginPath();
            ctx.arc(node.x, node.y, radius * 0.68, 0, Math.PI * 2);
            ctx.stroke();
        }
    }

    drawBursts(ctx) {
        this.bursts = this.bursts.filter(burst => burst.life > 0);
        for (const burst of this.bursts) {
            burst.life -= 0.035;
            const radius = (1 - burst.life) * 48;
            ctx.strokeStyle = `rgba(117, 244, 255, ${burst.life})`;
            ctx.lineWidth = 1.5 * burst.life;
            ctx.beginPath();
            ctx.arc(burst.x, burst.y, radius, 0, Math.PI * 2);
            ctx.stroke();
            for (let i = 0; i < 7; i++) {
                const angle = (Math.PI * 2 * i) / 7;
                ctx.fillStyle = `rgba(182, 250, 255, ${burst.life})`;
                ctx.beginPath();
                ctx.arc(burst.x + Math.cos(angle) * radius, burst.y + Math.sin(angle) * radius, 1.3, 0, Math.PI * 2);
                ctx.fill();
            }
        }
    }

    drawFloaters(ctx) {
        this.floaters = this.floaters.filter(floater => floater.life > 0);
        for (const floater of this.floaters) {
            floater.life -= 0.012;
            floater.y -= 0.45;
            ctx.globalAlpha = Math.max(0, floater.life);
            ctx.fillStyle = '#b7fbff';
            ctx.font = '10px monospace';
            ctx.textAlign = 'center';
            ctx.shadowColor = '#66e4ed';
            ctx.shadowBlur = 10;
            ctx.fillText(floater.text, floater.x, floater.y);
            ctx.shadowBlur = 0;
        }
        ctx.globalAlpha = 1;
    }

    drawWeatherOverlay(ctx, width, height, weather) {
        if (weather.key === 'quantum_flare') {
            const pulse = (Math.sin(this.time * 3) + 1) * 0.5;
            const flare = ctx.createRadialGradient(width * 0.52, height * 0.48, 0, width * 0.52, height * 0.48, width * 0.57);
            flare.addColorStop(0, `rgba(255, 197, 121, ${0.025 + pulse * 0.035})`);
            flare.addColorStop(1, 'rgba(255, 197, 121, 0)');
            ctx.fillStyle = flare;
            ctx.fillRect(0, 0, width, height);
        }
    }

    weatherAt(unixTime) {
        const phase = ((unixTime % 180) + 180) % 180;
        return WEATHER[Math.floor(phase / 45)];
    }

    handlePointer(event) {
        const rect = this.canvas.getBoundingClientRect();
        const x = event.clientX - rect.left;
        const y = event.clientY - rect.top;
        let closest = null;
        let distance = Infinity;
        for (const node of this.nodes) {
            const currentDistance = Math.hypot(node.x - x, node.y - y);
            if (currentDistance < distance) {
                distance = currentDistance;
                closest = node;
            }
        }
        if (closest && distance < closest.size * 2.6) {
            this.harvestNode(closest, x, y);
        }
    }

    harvestNode(node, x, y) {
        if (node.burst > 0.5) return;
        node.burst = 1;
        this.bursts.push({ x, y, life: 1 });
        Promise.resolve(this.onHarvest?.()).then(result => {
            if (result?.energy_awarded) {
                this.floaters.push({ x, y: y - 10, text: `+${result.energy_awarded} E`, life: 1 });
            }
        }).catch(error => {
            this.onError?.(error);
        });
    }
}
