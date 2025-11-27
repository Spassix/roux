/**
 * Roue de la chance - Animation et logique
 */

class WheelOfFortune {
    constructor() {
        this.prizes = [];
        this.isSpinning = false;
        this.canvas = null;
        this.ctx = null;
        this.angle = 0;
        this.spinAngle = 0;
        this.selectedPrize = null;
        this.modal = null;
        this.userTelegramId = this.getTelegramUserId();
        this.userTelegramUsername = this.getTelegramUsername();
    }

    getTelegramUserId() {
        // Essayer de récupérer depuis Telegram WebApp
        if (typeof window.Telegram !== 'undefined' && window.Telegram.WebApp) {
            const initData = window.Telegram.WebApp.initDataUnsafe;
            if (initData && initData.user) {
                const userId = initData.user.id.toString();
                // Stocker dans localStorage pour persistance
                localStorage.setItem('tg_user_id', userId);
                return userId;
            }
        }
        // Essayer depuis localStorage
        const storedId = localStorage.getItem('tg_user_id');
        if (storedId) {
            return storedId;
        }
        // Fallback: utiliser sessionStorage ou générer un ID temporaire
        return sessionStorage.getItem('telegram_user_id') || null;
    }

    getTelegramUsername() {
        if (typeof window.Telegram !== 'undefined' && window.Telegram.WebApp) {
            const initData = window.Telegram.WebApp.initDataUnsafe;
            if (initData && initData.user) {
                return initData.user.username || initData.user.first_name || 'Utilisateur';
            }
        }
        return sessionStorage.getItem('telegram_username') || 'Utilisateur';
    }

    async checkAvailability(cartAmount) {
        try {
            // Utiliser un identifiant unique même si pas d'ID Telegram
            const userId = this.userTelegramId || this.getUniqueUserId();
            const response = await fetch(`../api/wheel.php?action=check&cart_amount=${cartAmount}&user_telegram_id=${userId || ''}`);
            const data = await response.json();
            
            // Le serveur est la source de vérité
            // Si le serveur dit que c'est disponible, effacer le localStorage (au cas où il y aurait eu une réinitialisation)
            if (data.available === true) {
                localStorage.removeItem('wheel_spun_' + userId);
            } else if (data.reason === 'already_spun') {
                // Si le serveur confirme qu'on a déjà tourné, mettre à jour le localStorage
                localStorage.setItem('wheel_spun_' + userId, 'true');
            }
            
            return data;
        } catch (error) {
            console.error('Erreur vérification roue:', error);
            return { available: false, reason: 'error' };
        }
    }
    
    getUniqueUserId() {
        // Générer ou récupérer un ID unique basé sur le navigateur
        let uniqueId = localStorage.getItem('browser_unique_id');
        if (!uniqueId) {
            // Créer un ID unique basé sur plusieurs facteurs
            const components = [
                navigator.userAgent,
                navigator.language,
                screen.width + 'x' + screen.height,
                new Date().getTimezoneOffset()
            ];
            uniqueId = 'browser_' + btoa(components.join('|')).substring(0, 32);
            localStorage.setItem('browser_unique_id', uniqueId);
        }
        return uniqueId;
    }

    async loadPrizes() {
        try {
            const response = await fetch('../api/wheel.php?action=prizes');
            const data = await response.json();
            if (data.success && data.prizes) {
                this.prizes = data.prizes;
                return true;
            }
            return false;
        } catch (error) {
            console.error('Erreur chargement gains:', error);
            return false;
        }
    }

    async spin(cartAmount) {
        if (this.isSpinning) return;

        this.isSpinning = true;
        const spinButton = document.getElementById('wheel-spin-btn');
        if (spinButton) {
            spinButton.disabled = true;
            spinButton.textContent = '⏳ En cours...';
        }

        try {
            // Utiliser un identifiant unique même si pas d'ID Telegram
            const userId = this.userTelegramId || this.getUniqueUserId();
            const response = await fetch('../api/wheel.php?action=spin', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    cart_amount: cartAmount,
                    user_telegram_id: userId,
                    user_telegram_username: this.userTelegramUsername || ('User_' + userId.substring(0, 20))
                })
            });

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.error || 'Erreur lors du tour de roue');
            }

            this.selectedPrize = data.prize;
            const prizeIndex = this.prizes.findIndex(p => p.id === data.prize.id);
            
            // Calculer l'angle de rotation pour que la flèche s'arrête dans le segment gagnant
            // Dans le canvas, 0° = droite, 90° = bas, 180° = gauche, 270° = haut
            // La flèche pointe vers le haut, donc vers 270° (ou -90°)
            const sliceAngle = 360 / this.prizes.length; // Angle de chaque segment en degrés
            
            // Calculer une position aléatoire dans le segment gagnant (pas au centre exact pour plus de suspense)
            // On prend une position entre 30% et 70% du segment pour être sûr d'être dedans
            const randomOffset = 0.3 + Math.random() * 0.4; // Entre 30% et 70% du segment
            const prizeAngle = prizeIndex * sliceAngle + sliceAngle * randomOffset;
            
            // Pour que cette position soit en haut (270°), on doit tourner la roue
            // La formule : targetAngle = 270° - prizeAngle
            let targetAngle = (270 - prizeAngle) % 360;
            if (targetAngle < 0) targetAngle += 360;
            
            // Ajouter plusieurs tours complets pour l'effet de suspense
            const spins = 5 + Math.random() * 2; // Entre 5 et 7 tours complets pour plus de suspense
            this.spinAngle = spins * 360 + targetAngle;
            
            // Animer la rotation
            this.animateSpin(() => {
                this.isSpinning = false;
                // Marquer que l'utilisateur a tourné (localStorage)
                const userId = this.userTelegramId || this.getUniqueUserId();
                localStorage.setItem('wheel_spun_' + userId, 'true');
                this.showResult(data.prize, data.code);
            });

        } catch (error) {
            this.isSpinning = false;
            if (spinButton) {
                spinButton.disabled = false;
                spinButton.textContent = '🎡 Tourner !';
            }
            alert('Erreur: ' + error.message);
        }
    }

    animateSpin(callback) {
        const startAngle = this.angle;
        const endAngle = startAngle + this.spinAngle;
        const duration = 5000 + Math.random() * 1000; // Entre 5 et 6 secondes pour plus de suspense
        const startTime = performance.now();
        const easing = (t) => {
            // Easing function pour ralentir progressivement (courbe plus prononcée pour plus de suspense)
            return 1 - Math.pow(1 - t, 4); // Puissance 4 au lieu de 3 pour ralentir plus à la fin
        };

        const animate = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const eased = easing(progress);
            
            this.angle = startAngle + (endAngle - startAngle) * eased;
            this.draw();
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            } else {
                this.angle = endAngle % 360;
                if (callback) callback();
            }
        };

        requestAnimationFrame(animate);
    }

    draw() {
        if (!this.ctx || !this.canvas) return;

        const centerX = this.canvas.width / 2;
        const centerY = this.canvas.height / 2;
        const radius = Math.min(centerX, centerY) - 20;

        // Effacer le canvas
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

        // Dessiner la roue
        const sliceAngle = (2 * Math.PI) / this.prizes.length;
        
        this.prizes.forEach((prize, index) => {
            const startAngle = index * sliceAngle + this.angle * Math.PI / 180;
            const endAngle = (index + 1) * sliceAngle + this.angle * Math.PI / 180;

            // Couleur du segment
            this.ctx.fillStyle = prize.color || '#FFD700';
            this.ctx.strokeStyle = '#fff';
            this.ctx.lineWidth = 3;

            // Dessiner le segment
            this.ctx.beginPath();
            this.ctx.moveTo(centerX, centerY);
            this.ctx.arc(centerX, centerY, radius, startAngle, endAngle);
            this.ctx.closePath();
            this.ctx.fill();
            this.ctx.stroke();

            // Texte sur le segment
            const textAngle = startAngle + sliceAngle / 2;
            const textRadius = radius * 0.7;
            const textX = centerX + Math.cos(textAngle) * textRadius;
            const textY = centerY + Math.sin(textAngle) * textRadius;

            this.ctx.save();
            this.ctx.translate(textX, textY);
            this.ctx.rotate(textAngle + Math.PI / 2);
            this.ctx.fillStyle = '#000';
            this.ctx.font = 'bold 14px Arial';
            this.ctx.textAlign = 'center';
            this.ctx.textBaseline = 'middle';
            
            // Tronquer le texte si trop long
            const maxWidth = radius * 0.4;
            let text = prize.name;
            if (this.ctx.measureText(text).width > maxWidth) {
                text = text.substring(0, 10) + '...';
            }
            
            this.ctx.fillText(text, 0, 0);
            this.ctx.restore();
        });

        // Dessiner le pointeur central
        this.ctx.fillStyle = '#fff';
        this.ctx.strokeStyle = '#000';
        this.ctx.lineWidth = 3;
        this.ctx.beginPath();
        this.ctx.moveTo(centerX, centerY - radius - 10);
        this.ctx.lineTo(centerX - 15, centerY - radius + 5);
        this.ctx.lineTo(centerX + 15, centerY - radius + 5);
        this.ctx.closePath();
        this.ctx.fill();
        this.ctx.stroke();

        // Cercle central
        this.ctx.fillStyle = '#fff';
        this.ctx.beginPath();
        this.ctx.arc(centerX, centerY, 30, 0, 2 * Math.PI);
        this.ctx.fill();
        this.ctx.strokeStyle = '#000';
        this.ctx.lineWidth = 3;
        this.ctx.stroke();
    }

    showResult(prize, code) {
        const resultDiv = document.getElementById('wheel-result');
        if (!resultDiv) return;

        resultDiv.innerHTML = `
            <div style="text-align: center; padding: 2rem;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">🎉</div>
                <h2 style="color: #fff; font-size: 1.5rem; margin-bottom: 1rem; font-weight: 700;">
                    Félicitations !
                </h2>
                <div style="background: ${prize.color}; padding: 1.5rem; border-radius: 1rem; margin-bottom: 1.5rem;">
                    <div style="font-size: 2rem; margin-bottom: 0.5rem;">${prize.name}</div>
                    <div style="font-size: 1.125rem; opacity: 0.9;">${prize.description || ''}</div>
                </div>
                <div style="background: rgba(255, 255, 255, 0.1); padding: 1.5rem; border-radius: 0.75rem; margin-bottom: 1.5rem;">
                    <div style="color: #999; margin-bottom: 0.5rem; font-size: 0.875rem;">Votre code promo:</div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <div style="background: #000; color: #FFD700; padding: 1rem; border-radius: 0.5rem; font-size: 1.5rem; font-weight: 700; font-family: monospace; letter-spacing: 0.1em; flex: 1;">
                            ${code}
                        </div>
                        <button onclick="copyWheelCode('${code}')" 
                                id="copy-wheel-code-btn"
                                style="padding: 1rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; font-size: 1rem; white-space: nowrap; transition: all 0.3s;"
                                onmouseover="this.style.transform='scale(1.05)'"
                                onmouseout="this.style.transform='scale(1)'">
                            📋 Copier
                        </button>
                    </div>
                    <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                        <button onclick="applyWheelCode('${code}')" 
                                id="apply-wheel-code-btn"
                                style="flex: 1; padding: 1rem; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff; border: none; border-radius: 0.5rem; font-weight: 700; cursor: pointer; font-size: 1rem; transition: all 0.3s;"
                                onmouseover="this.style.transform='scale(1.02)'"
                                onmouseout="this.style.transform='scale(1)'">
                            ✅ Appliquer le code
                        </button>
                    </div>
                    <div style="color: #999; margin-top: 0.5rem; font-size: 0.75rem;">
                        Cliquez sur "Appliquer le code" pour l'utiliser automatiquement dans votre panier !
                    </div>
                </div>
                <button onclick="wheel.closeModal()" 
                        style="padding: 0.75rem 2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; font-size: 1rem;">
                    Fermer
                </button>
            </div>
        `;
        resultDiv.style.display = 'block';
    }

    createModal() {
        if (this.modal) return;

        const modal = document.createElement('div');
        modal.id = 'wheel-modal';
        modal.style.cssText = `
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.9);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            backdrop-filter: blur(10px);
        `;

        modal.innerHTML = `
            <div style="background: rgba(26, 29, 41, 0.95); border: 2px solid rgba(255, 215, 0, 0.5); border-radius: 2rem; padding: 2rem; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto; position: relative;">
                <button onclick="wheel.closeModal()" 
                        style="position: absolute; top: 1rem; right: 1rem; background: transparent; border: none; color: #fff; font-size: 2rem; cursor: pointer; z-index: 10;">
                    ✕
                </button>
                <div style="text-align: center; margin-bottom: 2rem;">
                    <h2 style="color: #fff; font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">🎡 Roue de la chance</h2>
                    <p style="color: #999;">Tournez la roue et gagnez un code promo !</p>
                    <p style="color: #FFD700; font-size: 0.875rem; margin-top: 0.5rem; font-weight: 600;">⚠️ Attention : Vous ne pouvez tourner qu'une seule fois !</p>
                </div>
                <div style="display: flex; justify-content: center; margin-bottom: 2rem;">
                    <canvas id="wheel-canvas" width="400" height="400" style="max-width: 100%; border-radius: 50%; box-shadow: 0 10px 40px rgba(255, 215, 0, 0.3);"></canvas>
                </div>
                <div id="wheel-result" style="display: none;"></div>
                <div id="wheel-spin-container" style="text-align: center;">
                    <button id="wheel-spin-btn" 
                            onclick="wheel.startSpin()"
                            style="padding: 1rem 3rem; background: linear-gradient(135deg, #FF6B6B 0%, #FFD93D 50%, #6BCF7F 100%); color: #000; border: none; border-radius: 1rem; font-weight: 700; font-size: 1.25rem; cursor: pointer; box-shadow: 0 4px 20px rgba(255, 215, 0, 0.4); transition: all 0.3s;">
                        🎡 Tourner ! (1 seule chance)
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        this.modal = modal;
        this.canvas = document.getElementById('wheel-canvas');
        this.ctx = this.canvas.getContext('2d');

        // Ajuster la taille du canvas
        const resizeCanvas = () => {
            const maxSize = Math.min(window.innerWidth * 0.8, 400);
            this.canvas.width = maxSize;
            this.canvas.height = maxSize;
            this.draw();
        };
        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);
    }

    async openModal(cartAmount) {
        this.createModal();
        
        // Charger les gains
        const loaded = await this.loadPrizes();
        if (!loaded || this.prizes.length === 0) {
            alert('Impossible de charger les gains. Veuillez réessayer plus tard.');
            return;
        }

        // Stocker le montant du panier
        this.cartAmount = cartAmount;

        // Dessiner la roue initiale
        this.draw();

        // Afficher la modale
        this.modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    async startSpin() {
        if (this.isSpinning) return;
        await this.spin(this.cartAmount);
    }

    closeModal() {
        if (this.modal) {
            this.modal.style.display = 'none';
            document.body.style.overflow = '';
        }
        // Masquer le bouton après utilisation
        const wheelButtonContainer = document.getElementById('wheel-button-container');
        if (wheelButtonContainer) {
            wheelButtonContainer.style.display = 'none';
        }
    }
}

// Fonction pour appliquer automatiquement le code promo de la roue
function applyWheelCode(code) {
    // Mettre à jour le bouton pour indiquer qu'on applique
    const applyBtn = document.getElementById('apply-wheel-code-btn');
    const originalText = applyBtn ? applyBtn.innerHTML : '';
    
    if (applyBtn) {
        applyBtn.innerHTML = '⏳ Application...';
        applyBtn.disabled = true;
        applyBtn.style.opacity = '0.7';
    }
    
    // Fermer la modale de la roue d'abord
    if (window.wheel && typeof window.wheel.closeModal === 'function') {
        window.wheel.closeModal();
    }
    
    // Utiliser une approche directe : créer un formulaire temporaire et le soumettre
    // C'est plus fiable que de chercher le formulaire existant
    setTimeout(() => {
        // Créer un formulaire temporaire pour soumettre le code
        const tempForm = document.createElement('form');
        tempForm.method = 'POST';
        tempForm.action = window.location.pathname || 'cart.php';
        tempForm.style.display = 'none';
        
        const codeInput = document.createElement('input');
        codeInput.type = 'hidden';
        codeInput.name = 'promo_code';
        codeInput.value = code.toUpperCase();
        
        const applyInput = document.createElement('input');
        applyInput.type = 'hidden';
        applyInput.name = 'apply_promo';
        applyInput.value = '1';
        
        tempForm.appendChild(codeInput);
        tempForm.appendChild(applyInput);
        document.body.appendChild(tempForm);
        
        // Soumettre le formulaire
        tempForm.submit();
    }, 300); // Délai court pour fermer la modale
}

// Fonction pour copier le code promo de la roue
function copyWheelCode(code) {
    navigator.clipboard.writeText(code).then(() => {
        const btn = document.getElementById('copy-wheel-code-btn');
        if (btn) {
            const originalText = btn.innerHTML;
            btn.innerHTML = '✅ Copié !';
            btn.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
            }, 2000);
        }
    }).catch(err => {
        console.error('Erreur lors de la copie:', err);
        // Fallback pour les navigateurs plus anciens
        const textArea = document.createElement('textarea');
        textArea.value = code;
        textArea.style.position = 'fixed';
        textArea.style.opacity = '0';
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            const btn = document.getElementById('copy-wheel-code-btn');
            if (btn) {
                const originalText = btn.innerHTML;
                btn.innerHTML = '✅ Copié !';
                btn.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
                }, 2000);
            }
        } catch (err) {
            alert('Impossible de copier. Code: ' + code);
        }
        document.body.removeChild(textArea);
    });
}

// Initialiser la roue
const wheel = new WheelOfFortune();

// Vérifier la disponibilité au chargement de la page
document.addEventListener('DOMContentLoaded', async () => {
    const wheelButtonContainer = document.getElementById('wheel-button-container');
    if (!wheelButtonContainer) return;

    // Calculer le montant du panier depuis le sous-total affiché
    // Méthode 1: Chercher le sous-total dans le résumé
    let cartTotal = 0;
    const subtotalElement = document.querySelector('.summary-row span[style*="font-weight: 700"]');
    if (subtotalElement) {
        const subtotalText = subtotalElement.textContent || '0';
        cartTotal = parseFloat(subtotalText.replace(/[^\d.,]/g, '').replace(',', '.').replace(/\s/g, ''));
    }
    
    // Méthode 2: Si pas trouvé, calculer depuis les items
    if (cartTotal === 0 || isNaN(cartTotal)) {
        const cartItems = document.querySelectorAll('.cart-item-card');
        cartTotal = 0;
        cartItems.forEach(item => {
            const priceElement = item.querySelector('.cart-item-price');
            if (priceElement) {
                const priceText = priceElement.textContent || '0';
                const price = parseFloat(priceText.replace(/[^\d.,]/g, '').replace(',', '.').replace(/\s/g, ''));
                if (!isNaN(price)) {
                    // Chercher la quantité
                    const quantityInput = item.querySelector('input[type="number"]');
                    const quantity = quantityInput ? parseInt(quantityInput.value || '1') : 1;
                    cartTotal += price * quantity;
                }
            }
        });
    }

    // Si toujours 0, essayer de récupérer depuis PHP (via data attribute)
    if (cartTotal === 0 || isNaN(cartTotal)) {
        const summaryCard = document.querySelector('.summary-card');
        if (summaryCard && summaryCard.dataset.subtotal) {
            cartTotal = parseFloat(summaryCard.dataset.subtotal);
        }
    }

    // Vérifier la disponibilité seulement si on a un montant valide
    if (cartTotal > 0 && !isNaN(cartTotal)) {
        const availability = await wheel.checkAvailability(cartTotal);
        
        if (availability.available) {
            wheelButtonContainer.style.display = 'block';
            const triggerBtn = document.getElementById('wheel-trigger-btn');
            if (triggerBtn) {
                triggerBtn.addEventListener('click', () => {
                    wheel.openModal(cartTotal);
                });
            }
        } else {
            wheelButtonContainer.style.display = 'none';
            // Afficher un message si l'utilisateur a déjà tourné
            if (availability.reason === 'already_spun') {
                const message = document.createElement('div');
                message.style.cssText = 'margin: 1rem 0; padding: 1rem; background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.5); border-radius: 0.5rem; color: #fff; text-align: center;';
                message.textContent = '⚠️ Vous avez déjà tourné la roue de la chance ! Chaque utilisateur ne peut tourner qu\'une seule fois.';
                wheelButtonContainer.parentNode.insertBefore(message, wheelButtonContainer);
            }
        }
    } else {
        wheelButtonContainer.style.display = 'none';
    }
});

