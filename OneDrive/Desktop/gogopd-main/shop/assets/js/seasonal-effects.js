/**
 * SYSTÈME D'ÉVÉNEMENTS SAISONNIERS - JAVASCRIPT
 * Gère toutes les animations et effets dynamiques avec effets 3D
 */

class SeasonalEffects {
    constructor(eventName) {
        this.eventName = eventName;
        this.normalizedName = this.normalizeEventName(eventName);
        
        // Détecter si on est sur mobile ou Telegram Mini App
        const isMobile = window.innerWidth <= 768;
        const isTelegram = window.Telegram && window.Telegram.WebApp;
        const isSmallScreen = window.innerWidth <= 480;
        
        // Stocker les infos pour les intervalles
        this.isMobile = isMobile;
        this.isTelegram = isTelegram;
        this.isSmallScreen = isSmallScreen;
        
        // Ajuster le nombre d'éléments selon le device - RÉDUIT pour être moins intrusif
        if (isSmallScreen || isTelegram) {
            // Très petits écrans ou Telegram Mini App - TRÈS PEU d'éléments
            this.maxElements = {
                snowflakes: 8,
                bats: 3,
                hearts: 5,
                petals: 6,
                eggs: 3,
                confetti: 8,
                fireworks: 2,
                stars: 4,
                shootingStars: 2
            };
            // Intervalles TRÈS longs pour effets subtils
            this.creationIntervals = {
                snowflakes: 1200,
                bats: 4000,
                hearts: 2500,
                petals: 2000,
                eggs: 3000,
                confetti: 1000,
                fireworks: 5000,
                stars: 4000,
                shootingStars: 5000
            };
        } else if (isMobile) {
            // Mobile normal - nombre réduit
            this.maxElements = {
                snowflakes: 12,
                bats: 5,
                hearts: 8,
                petals: 10,
                eggs: 5,
                confetti: 12,
                fireworks: 4,
                stars: 6,
                shootingStars: 4
            };
            // Intervalles longs pour effets subtils
            this.creationIntervals = {
                snowflakes: 1000,
                bats: 3000,
                hearts: 2000,
                petals: 1500,
                eggs: 2500,
                confetti: 800,
                fireworks: 4000,
                stars: 3000,
                shootingStars: 4000
            };
        } else {
            // Desktop - nombre modéré (pas maximum)
            this.maxElements = {
                snowflakes: 18,
                bats: 8,
                hearts: 12,
                petals: 15,
                eggs: 8,
                confetti: 18,
                fireworks: 6,
                stars: 10,
                shootingStars: 6
            };
            // Intervalles modérés pour desktop
            this.creationIntervals = {
                snowflakes: 800,
                bats: 2500,
                hearts: 1500,
                petals: 1200,
                eggs: 2000,
                confetti: 600,
                fireworks: 3500,
                stars: 2500,
                shootingStars: 3000
            };
        }
        this.activeElements = {
            snowflakes: 0,
            bats: 0,
            hearts: 0,
            petals: 0,
            eggs: 0,
            confetti: 0,
            fireworks: 0,
            stars: 0,
            shootingStars: 0
        };
        
        this.applyTheme();
        this.init();
    }
    
    normalizeEventName(name) {
        const map = {
            'Noël': 'noel',
            'noel': 'noel',
            'St-Valentin': 'saint-valentin',
            'saint-valentin': 'saint-valentin',
            'Pâques': 'paques',
            'paques': 'paques',
            'Nouvel An': 'nouvel-an',
            'nouvel-an': 'nouvel-an',
            'Halloween': 'halloween',
            'halloween': 'halloween'
        };
        return map[name] || name.toLowerCase().replace(/\s+/g, '-');
    }
    
    applyTheme() {
        if (this.normalizedName) {
            document.body.classList.add(`seasonal-${this.normalizedName}`);
        }
    }
    
    init() {
        switch (this.normalizedName) {
            case 'noel':
                this.initChristmas();
                break;
            case 'halloween':
                this.initHalloween();
                break;
            case 'saint-valentin':
                this.initValentine();
                break;
            case 'paques':
                this.initEaster();
                break;
            case 'nouvel-an':
                this.initNewYear();
                break;
        }
    }
    
    // ============================================
    // NOËL
    // ============================================
    
    initChristmas() {
        this.createRealGarland();
        this.createChristmasBulbs();
        this.startSnowflakes();
        // Étoiles supprimées comme demandé
    }
    
    createRealGarland() {
        // Créer la guirlande avec fil SVG courbé
        const garland = document.createElement('div');
        garland.className = 'christmas-garland';
        
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 1000 25');
        svg.setAttribute('preserveAspectRatio', 'none');
        svg.style.width = '100%';
        svg.style.height = '100%';
        
        // Créer une courbe de Bézier pour la guirlande
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', 'M 0,12 Q 250,8 500,12 T 1000,12');
        path.setAttribute('stroke', '#16a34a');
        path.setAttribute('stroke-width', '4');
        path.setAttribute('fill', 'none');
        
        svg.appendChild(path);
        garland.appendChild(svg);
        document.body.appendChild(garland);
        
        this.garlandSvg = svg;
        this.garlandPath = path;
    }
    
    createChristmasBulbs() {
        const bulbsContainer = document.createElement('div');
        bulbsContainer.className = 'christmas-bulbs';
        document.body.appendChild(bulbsContainer);
        
        // Créer 12 bulbes positionnés le long de la courbe
        const bulbCount = 12;
        const colors = ['red', 'green', 'gold', 'blue'];
        
        for (let i = 0; i < bulbCount; i++) {
            const bulb = document.createElement('div');
            bulb.className = `christmas-bulb ${colors[i % colors.length]}`;
            
            // Positionner le long de la courbe
            const xPercent = (i / (bulbCount - 1)) * 100;
            const left = `calc(${xPercent}% - 14px)`;
            const top = this.calculateBulbYPosition(xPercent);
            
            bulb.style.left = left;
            bulb.style.top = `${top}px`;
            bulb.style.animationDelay = `${i * 0.15}s`;
            
            bulbsContainer.appendChild(bulb);
        }
    }
    
    calculateBulbYPosition(xPercent) {
        // Approximation de la courbe de Bézier
        const t = xPercent / 100;
        const y = 12 - 8 * Math.sin(Math.PI * t);
        return 10 + (y / 25) * 3;
    }
    
    startSnowflakes() {
        const createSnowflake = () => {
            if (this.activeElements.snowflakes >= this.maxElements.snowflakes) {
                return;
            }
            
            const snowflake = document.createElement('div');
            snowflake.className = 'snowflake';
            snowflake.innerHTML = '❄';
            
            const startX = Math.random() * window.innerWidth;
            const duration = 6 + Math.random() * 8; // 6-14 secondes
            const delay = Math.random() * 2;
            const size = 1 + Math.random() * 1.5; // Taille entre 1rem et 2.5rem
            
            snowflake.style.left = `${startX}px`;
            snowflake.style.animationDuration = `${duration}s`;
            snowflake.style.animationDelay = `${delay}s`;
            snowflake.style.fontSize = `${size}rem`;
            
            // Ajouter une translation horizontale aléatoire
            const xOffset = (Math.random() - 0.5) * 100;
            snowflake.style.setProperty('--x-offset', `${xOffset}px`);
            
            document.body.appendChild(snowflake);
            this.activeElements.snowflakes++;
            
            setTimeout(() => {
                if (snowflake.parentNode) {
                    snowflake.parentNode.removeChild(snowflake);
                    this.activeElements.snowflakes--;
                }
            }, (duration + delay) * 1000);
        };
        
        // Créer des flocons selon l'intervalle adapté au device
        const interval = this.creationIntervals.snowflakes || 300;
        const initialCount = this.isSmallScreen || this.isTelegram ? 8 : (this.isMobile ? 12 : 15);
        this.snowflakeInterval = setInterval(createSnowflake, interval);
        // Créer des flocons initiaux selon le device
        for (let i = 0; i < initialCount; i++) {
            setTimeout(createSnowflake, i * (interval / 3));
        }
    }
    
    startStars() {
        const createStar = () => {
            if (this.activeElements.stars >= this.maxElements.stars) {
                return;
            }
            
            const star = document.createElement('div');
            star.className = 'star';
            star.innerHTML = '⭐';
            
            const x = Math.random() * window.innerWidth;
            const y = Math.random() * (window.innerHeight * 0.6); // Dans la partie supérieure
            const delay = Math.random() * 2;
            
            star.style.left = `${x}px`;
            star.style.top = `${y}px`;
            star.style.animationDelay = `${delay}s`;
            
            document.body.appendChild(star);
            this.activeElements.stars++;
        };
        
        // Créer des étoiles initiales
        for (let i = 0; i < 15; i++) {
            setTimeout(createStar, i * 150);
        }
    }
    
    // ============================================
    // HALLOWEEN
    // ============================================
    
    initHalloween() {
        this.startBats();
        this.createFallingLeaves(); // Remplace les toiles d'araignée
        this.createPumpkins();
    }
    
    startBats() {
        const createBat = () => {
            if (this.activeElements.bats >= this.maxElements.bats) {
                return;
            }
            
            const bat = document.createElement('div');
            bat.className = 'bat';
            bat.innerHTML = '🦇';
            
            const startY = Math.random() * (window.innerHeight * 0.7);
            const duration = 10 + Math.random() * 6;
            const delay = Math.random() * 3;
            
            bat.style.left = '-120px';
            bat.style.top = `${startY}px`;
            bat.style.animationDuration = `${duration}s`;
            bat.style.animationDelay = `${delay}s`;
            
            document.body.appendChild(bat);
            this.activeElements.bats++;
            
            setTimeout(() => {
                if (bat.parentNode) {
                    bat.parentNode.removeChild(bat);
                    this.activeElements.bats--;
                }
            }, (duration + delay) * 1000);
        };
        
        const batInterval = this.creationIntervals?.bats || 800;
        this.batInterval = setInterval(createBat, batInterval);
        for (let i = 0; i < 8; i++) {
            setTimeout(createBat, i * 300);
        }
    }
    
    createPumpkins() {
        // Positionner les citrouilles en bas mais limitées
        const maxBottom = Math.min(window.innerHeight - 150, 200);
        const positions = [
            { bottom: `${maxBottom}px`, left: '30px' },
            { bottom: `${maxBottom}px`, right: '30px' },
            { bottom: `${maxBottom}px`, left: '50%', transform: 'translateX(-50%)' }
        ];
        
        positions.forEach((pos, i) => {
            const pumpkin = document.createElement('div');
            pumpkin.className = 'pumpkin';
            pumpkin.innerHTML = '🎃';
            
            Object.assign(pumpkin.style, pos);
            pumpkin.style.setProperty('--pumpkin-bottom', `${maxBottom}px`);
            pumpkin.style.animationDelay = `${i * 0.4}s`;
            
            document.body.appendChild(pumpkin);
        });
    }
    
    // ============================================
    // SAINT-VALENTIN
    // ============================================
    
    initValentine() {
        this.startHearts();
        this.startPetals();
        this.createRoses();
    }
    
    startHearts() {
        const createHeart = () => {
            if (this.activeElements.hearts >= this.maxElements.hearts) {
                return;
            }
            
            const heart = document.createElement('div');
            heart.className = 'heart';
            const hearts = ['❤️', '💕', '💖', '💗', '💓'];
            heart.innerHTML = hearts[Math.floor(Math.random() * hearts.length)];
            
            const startX = Math.random() * window.innerWidth;
            const duration = 8 + Math.random() * 6;
            const delay = Math.random() * 2;
            
            heart.style.left = `${startX}px`;
            heart.style.animationDuration = `${duration}s`;
            heart.style.animationDelay = `${delay}s`;
            
            document.body.appendChild(heart);
            this.activeElements.hearts++;
            
            setTimeout(() => {
                if (heart.parentNode) {
                    heart.parentNode.removeChild(heart);
                    this.activeElements.hearts--;
                }
            }, (duration + delay) * 1000);
        };
        
        const heartInterval = this.creationIntervals?.hearts || 400;
        this.heartInterval = setInterval(createHeart, heartInterval);
        for (let i = 0; i < 10; i++) {
            setTimeout(createHeart, i * 200);
        }
    }
    
    startPetals() {
        const createPetal = () => {
            if (this.activeElements.petals >= this.maxElements.petals) {
                return;
            }
            
            const petal = document.createElement('div');
            petal.className = 'rose-petal';
            
            const startX = Math.random() * window.innerWidth;
            const duration = 5 + Math.random() * 4;
            const delay = Math.random() * 1;
            
            petal.style.left = `${startX}px`;
            petal.style.animationDuration = `${duration}s`;
            petal.style.animationDelay = `${delay}s`;
            
            document.body.appendChild(petal);
            this.activeElements.petals++;
            
            setTimeout(() => {
                if (petal.parentNode) {
                    petal.parentNode.removeChild(petal);
                    this.activeElements.petals--;
                }
            }, (duration + delay) * 1000);
        };
        
        const petalInterval = this.creationIntervals?.petals || 250;
        this.petalInterval = setInterval(createPetal, petalInterval);
        for (let i = 0; i < 15; i++) {
            setTimeout(createPetal, i * 100);
        }
    }
    
    createRoses() {
        // Positionner les roses en haut de l'écran
        const positions = [
            { top: '100px', left: '20%' },
            { top: '100px', left: '50%', transform: 'translateX(-50%)' },
            { top: '100px', right: '20%' }
        ];
        
        positions.forEach((pos, i) => {
            const rose = document.createElement('div');
            rose.className = 'rose';
            rose.innerHTML = '🌹';
            
            Object.assign(rose.style, pos);
            rose.style.animationDelay = `${i * 0.3}s`;
            
            document.body.appendChild(rose);
        });
    }
    
    // ============================================
    // PÂQUES
    // ============================================
    
    initEaster() {
        this.startEggs();
        this.createBunny();
        this.createGrass();
    }
    
    startEggs() {
        const createEgg = () => {
            if (this.activeElements.eggs >= this.maxElements.eggs) {
                return;
            }
            
            const egg = document.createElement('div');
            const colors = ['green', 'yellow', 'pink', 'blue'];
            egg.className = `easter-egg ${colors[Math.floor(Math.random() * colors.length)]}`;
            
            const startX = Math.random() * window.innerWidth;
            const duration = 4 + Math.random() * 3;
            const delay = Math.random() * 1;
            
            // Limiter la position pour éviter le scroll infini
            const maxTop = Math.min(window.innerHeight - 100, window.innerHeight * 0.8);
            const topPos = Math.random() * maxTop;
            
            egg.style.left = `${startX}px`;
            egg.style.top = `${topPos}px`;
            egg.style.setProperty('--egg-top', `${topPos}px`);
            egg.style.animationDuration = `${duration}s`;
            egg.style.animationDelay = `${delay}s`;
            
            document.body.appendChild(egg);
            this.activeElements.eggs++;
            
            setTimeout(() => {
                if (egg.parentNode) {
                    egg.parentNode.removeChild(egg);
                    this.activeElements.eggs--;
                }
            }, (duration + delay) * 1000);
        };
        
        const eggInterval = this.creationIntervals?.eggs || 600;
        this.eggInterval = setInterval(createEgg, eggInterval);
        for (let i = 0; i < 8; i++) {
            setTimeout(createEgg, i * 200);
        }
    }
    
    createBunny() {
        const bunny = document.createElement('div');
        bunny.className = 'bunny';
        bunny.innerHTML = '🐰';
        
        // Limiter la position pour éviter le scroll infini
        const maxBottom = Math.min(window.innerHeight - 150, 200);
        bunny.style.right = '40px';
        bunny.style.bottom = `${maxBottom}px`;
        bunny.style.setProperty('--bunny-bottom', `${maxBottom}px`);
        bunny.style.setProperty('--bunny-right', '40px');
        
        document.body.appendChild(bunny);
    }
    
    createGrass() {
        const grass = document.createElement('div');
        grass.className = 'grass';
        document.body.appendChild(grass);
    }
    
    // ============================================
    // NOUVEL AN
    // ============================================
    
    initNewYear() {
        this.startFireworks();
        this.startConfetti();
        this.startShootingStars();
    }
    
    startFireworks() {
        const createFirework = () => {
            if (this.activeElements.fireworks >= this.maxElements.fireworks) {
                return;
            }
            
            const x = Math.random() * window.innerWidth;
            const y = 80 + Math.random() * (window.innerHeight * 0.4);
            
            const colors = ['blue', 'purple', 'gold'];
            const particleCount = 30; // Augmenté de 20 à 30
            
            for (let i = 0; i < particleCount; i++) {
                const firework = document.createElement('div');
                firework.className = `firework ${colors[Math.floor(Math.random() * colors.length)]}`;
                
                const angle = (i / particleCount) * Math.PI * 2;
                const distance = 60 + Math.random() * 120;
                const targetX = x + Math.cos(angle) * distance;
                const targetY = y + Math.sin(angle) * distance;
                
                firework.style.left = `${x}px`;
                firework.style.top = `${y}px`;
                firework.style.setProperty('--firework-y', `${y}px`);
                firework.style.animation = `firework-explode 1.5s ease-out forwards`;
                firework.style.animationDelay = `${Math.random() * 0.2}s`;
                
                document.body.appendChild(firework);
                
                setTimeout(() => {
                    if (firework.parentNode) {
                        firework.parentNode.removeChild(firework);
                    }
                }, 1500);
            }
            
            this.activeElements.fireworks++;
            
            setTimeout(() => {
                this.activeElements.fireworks--;
            }, 1500);
        };
        
        const fireworkInterval = this.creationIntervals?.fireworks || 2500;
        this.fireworkInterval = setInterval(createFirework, fireworkInterval);
        // Créer des feux d'artifice initiaux
        setTimeout(createFirework, 500);
        setTimeout(createFirework, 1500);
    }
    
    startConfetti() {
        const createConfetti = () => {
            if (this.activeElements.confetti >= this.maxElements.confetti) {
                return;
            }
            
            const confetti = document.createElement('div');
            const colors = ['blue', 'purple', 'gold', 'red', 'green'];
            confetti.className = `confetti ${colors[Math.floor(Math.random() * colors.length)]}`;
            
            const startX = Math.random() * window.innerWidth;
            const duration = 4 + Math.random() * 3;
            const delay = Math.random() * 1;
            
            confetti.style.left = `${startX}px`;
            confetti.style.animationDuration = `${duration}s`;
            confetti.style.animationDelay = `${delay}s`;
            
            document.body.appendChild(confetti);
            this.activeElements.confetti++;
            
            setTimeout(() => {
                if (confetti.parentNode) {
                    confetti.parentNode.removeChild(confetti);
                    this.activeElements.confetti--;
                }
            }, (duration + delay) * 1000);
        };
        
        const confettiInterval = this.creationIntervals?.confetti || 150;
        this.confettiInterval = setInterval(createConfetti, confettiInterval);
        for (let i = 0; i < 25; i++) {
            setTimeout(createConfetti, i * 80);
        }
    }
    
    startShootingStars() {
        const createShootingStar = () => {
            if (this.activeElements.shootingStars >= this.maxElements.shootingStars) {
                return;
            }
            
            const star = document.createElement('div');
            star.className = 'shooting-star';
            
            const startY = Math.random() * (window.innerHeight * 0.4);
            const duration = 2 + Math.random() * 1;
            const delay = Math.random() * 2;
            
            star.style.left = '0';
            star.style.top = `${startY}px`;
            star.style.animationDuration = `${duration}s`;
            star.style.animationDelay = `${delay}s`;
            
            document.body.appendChild(star);
            this.activeElements.shootingStars++;
            
            setTimeout(() => {
                if (star.parentNode) {
                    star.parentNode.removeChild(star);
                    this.activeElements.shootingStars--;
                }
            }, (duration + delay) * 1000);
        };
        
        const shootingStarInterval = this.creationIntervals?.shootingStars || 1500;
        this.shootingStarInterval = setInterval(createShootingStar, shootingStarInterval);
        for (let i = 0; i < 5; i++) {
            setTimeout(createShootingStar, i * 400);
        }
    }
    
    // Nettoyage
    destroy() {
        if (this.snowflakeInterval) clearInterval(this.snowflakeInterval);
        if (this.batInterval) clearInterval(this.batInterval);
        if (this.heartInterval) clearInterval(this.heartInterval);
        if (this.petalInterval) clearInterval(this.petalInterval);
        if (this.eggInterval) clearInterval(this.eggInterval);
        if (this.confettiInterval) clearInterval(this.confettiInterval);
        if (this.fireworkInterval) clearInterval(this.fireworkInterval);
        if (this.shootingStarInterval) clearInterval(this.shootingStarInterval);
    }
}

// Initialisation automatique
document.addEventListener('DOMContentLoaded', function() {
    const eventName = document.body.getAttribute('data-seasonal-event');
    if (eventName) {
        new SeasonalEffects(eventName);
    }
});
