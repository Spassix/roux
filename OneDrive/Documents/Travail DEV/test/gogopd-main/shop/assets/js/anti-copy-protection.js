/**
 * PROTECTION ANTI-COPIE RENFORCÉE
 * Empêche la copie de l'architecture et du code du site
 * ⚠️ Ce fichier est OBFUSQUÉ - Ne pas modifier directement
 */

(function() {
    'use strict';
    
    // ==========================================
    // 0. VÉRIFICATION BLOQUAGE PERSISTANT
    // ==========================================
    
    const _BLOCK_KEY = 'gogopd_webdev_blocked';
    const _BLOCK_COOKIE = 'webdev_blocked';
    const _BLOCK_PAGE = '/shop/webdev_blocked.php';
    
    // Lire un cookie par nom
    const _getCookie = (name) => {
        try {
            const value = document.cookie.split('; ').find(row => row.startsWith(name + '='));
            return value ? value.split('=')[1] : null;
        } catch (e) {
            return null;
        }
    };
    
    // Vérifier si l'accès est déjà bloqué (localStorage ou cookie)
    const _isBlocked = () => {
        let blocked = false;
        try {
            blocked = localStorage.getItem(_BLOCK_KEY) === '1';
        } catch (e) {}
        
        if (!blocked) {
            const cookieVal = _getCookie(_BLOCK_COOKIE);
            blocked = cookieVal === '1';
        }
        
        return blocked;
    };
    
    if (_isBlocked()) {
        // Rediriger immédiatement vers la page de blocage
        window.location.href = _BLOCK_PAGE;
        return;
    }
    
    // ==========================================
    // 1. PROTECTION CONTRE L'INSPECTION
    // ==========================================
    
    // Désactiver complètement la console
    const _console = window.console;
    const _logMethods = ['log', 'debug', 'info', 'warn', 'error', 'assert', 'dir', 'dirxml', 
                         'group', 'groupEnd', 'time', 'timeEnd', 'count', 'trace', 'profile', 
                         'profileEnd', 'table', 'clear', 'memory'];
    
    _logMethods.forEach(method => {
        try {
            Object.defineProperty(window.console, method, {
                get: function() {
                    return function() {};
                },
                configurable: false
            });
        } catch(e) {}
    });
    
    // Bloquer l'accès aux DevTools
    let _devtools = { open: false, orientation: null };
    const _threshold = 160;
    
    // Détection DevTools (méthodes non bloquantes)
    const _detectDevTools = () => {
        try {
            // Méthode 1: différence taille fenêtre / viewport
            const widthDiff  = window.outerWidth  - window.innerWidth;
            const heightDiff = window.outerHeight - window.innerHeight;
            const sizeCheck  = widthDiff > _threshold || heightDiff > _threshold;

            // Méthode 2: présence d'indicateurs webdriver / automation
            const webdriverCheck =
                navigator.webdriver === true ||
                !!window.__webdriver_evaluate ||
                !!window.__selenium_evaluate ||
                !!window.__driver_evaluate;

            return sizeCheck || webdriverCheck;
        } catch (e) {
            return false;
        }
    };
    
    // Vérification continue
    setInterval(() => {
        if (_detectDevTools() && !_devtools.open) {
            _devtools.open = true;
            _blockAccess();
        } else {
            _devtools.open = false;
        }
    }, 250); // Vérifie toutes les 250ms
    
    // ==========================================
    // 2. BLOCAGE DES TOUCHES
    // ==========================================
    
    document.addEventListener('keydown', function(e) {
        // F12
        if (e.keyCode === 123 || e.key === 'F12') {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            _blockAccess();
            return false;
        }
        
        // Ctrl+Shift+I (DevTools)
        if (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.key === 'I')) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            _blockAccess();
            return false;
        }
        
        // Ctrl+Shift+J (Console)
        if (e.ctrlKey && e.shiftKey && (e.keyCode === 74 || e.key === 'J')) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            _blockAccess();
            return false;
        }
        
        // Ctrl+U (View Source)
        if (e.ctrlKey && (e.keyCode === 85 || e.key === 'u')) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            _blockAccess();
            return false;
        }
        
        // Ctrl+Shift+C (Inspect Element)
        if (e.ctrlKey && e.shiftKey && (e.keyCode === 67 || e.key === 'C')) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            _blockAccess();
            return false;
        }
        
        // Ctrl+S (Save Page)
        if (e.ctrlKey && (e.keyCode === 83 || e.key === 's')) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
        
        // Ctrl+P (Print - peut être utilisé pour sauvegarder)
        if (e.ctrlKey && (e.keyCode === 80 || e.key === 'p')) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
        
        // Ctrl+A (Select All)
        if (e.ctrlKey && (e.keyCode === 65 || e.key === 'a')) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
    }, true); // Capture phase
    
    // ==========================================
    // 3. BLOCAGE DES ACTIONS MOUSE
    // ==========================================
    
    // Clic droit
    document.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        _blockAccess();
        return false;
    }, true);
    
    // Clic molette (peut ouvrir DevTools)
    document.addEventListener('mousedown', function(e) {
        if (e.button === 1) { // Molette
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
    }, true);
    
    // Sélection de texte
    document.addEventListener('selectstart', function(e) {
        e.preventDefault();
        e.stopPropagation();
        return false;
    }, true);
    
    // Drag & Drop
    document.addEventListener('dragstart', function(e) {
        e.preventDefault();
        e.stopPropagation();
        return false;
    }, true);
    
    // ==========================================
    // 4. BLOCAGE COPY/PASTE
    // ==========================================
    
    document.addEventListener('copy', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.clipboardData.setData('text/plain', '');
        _logCopyAttempt();
        return false;
    }, true);
    
    document.addEventListener('cut', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.clipboardData.setData('text/plain', '');
        return false;
    }, true);
    
    document.addEventListener('paste', function(e) {
        e.preventDefault();
        e.stopPropagation();
        return false;
    }, true);
    
    // ==========================================
    // 5. PROTECTION DU DOM
    // ==========================================
    
    // Empêcher l'inspection des propriétés
    Object.defineProperty(document, 'childNodes', {
        get: function() {
            _logInspectionAttempt();
            return [];
        },
        configurable: false
    });
    
    // Protéger window object
    Object.freeze(Object.getPrototypeOf(window));
    
    // ==========================================
    // 6. DÉTECTION DE SCRAPING
    // ==========================================
    
    // Détecter les extensions de scraping
    const _detectScrapers = () => {
        const _suspiciousPatterns = [
            'webdriver',
            '__webdriver_evaluate',
            '__selenium_evaluate',
            '__webdriver_script_function',
            '__webdriver_script_fn',
            '__fxdriver_evaluate',
            '__driver_unwrapped',
            '__webdriver_unwrapped',
            '__driver_evaluate',
            '__selenium_unwrapped',
            '__fxdriver_unwrapped',
            '_selenium',
            'calledSelenium',
            '_Selenium_IDE_Recorder',
            '_selenium',
            'calledSelenium',
            '$cdc_',
            '$chrome_asyncScriptInfo',
            'domAutomation',
            'domAutomationController'
        ];
        
        for (let pattern of _suspiciousPatterns) {
            if (window[pattern] || document[pattern] || navigator[pattern]) {
                return true;
            }
        }
        
        // Vérifier si webdriver est présent
        if (navigator.webdriver) {
            return true;
        }
        
        // Vérifier les propriétés modifiées par Selenium
        if (navigator.plugins.length === 0) {
            return true;
        }
        
        return false;
    };
    
    if (_detectScrapers()) {
        _blockAccess();
    }
    
    // ==========================================
    // 7. WATERMARKING (Détection de copie)
    // ==========================================
    
    const _addWatermark = () => {
        // Vérifier que document.body existe avant d'ajouter le watermark
        if (!document.body) {
            // Attendre que le DOM soit chargé
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', _addWatermark);
                return;
            } else {
                // Si le body n'existe toujours pas, essayer après un court délai
                setTimeout(_addWatermark, 100);
                return;
            }
        }
        
        // Ajouter des marqueurs invisibles dans le DOM
        const _marker = document.createElement('span');
        _marker.setAttribute('data-origin', 'gogopd-' + btoa(window.location.hostname).substring(0, 8));
        _marker.style.display = 'none';
        _marker.style.position = 'absolute';
        _marker.style.opacity = '0';
        _marker.style.width = '0';
        _marker.style.height = '0';
        _marker.textContent = 'GoGoPD-' + Date.now();
        
        try {
            document.body.appendChild(_marker);
        } catch(e) {
            // Ignorer l'erreur si body n'est pas encore disponible
        }
        
        // Ajouter dans les meta tags
        if (document.head) {
            const _meta = document.createElement('meta');
            _meta.name = 'gogopd-origin';
            _meta.content = window.location.hostname;
            document.head.appendChild(_meta);
        }
    };
    
    // Attendre que le DOM soit prêt avant d'ajouter le watermark
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', _addWatermark);
    } else {
        // DOM déjà chargé, mais attendre un peu pour être sûr que body existe
        setTimeout(_addWatermark, 0);
    }
    
    // ==========================================
    // 8. LOGGING DES TENTATIVES
    // ==========================================
    
    const _logCopyAttempt = () => {
        // Envoyer une alerte au serveur si nécessaire
        try {
            fetch('/api/security_log.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    type: 'copy_attempt',
                    timestamp: Date.now(),
                    url: window.location.href,
                    userAgent: navigator.userAgent
                })
            }).catch(() => {});
        } catch(e) {}
    };
    
    const _logInspectionAttempt = () => {
        try {
            fetch('/api/security_log.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    type: 'inspection_attempt',
                    timestamp: Date.now(),
                    url: window.location.href
                })
            }).catch(() => {});
        } catch(e) {}
    };
    
    // ==========================================
    // 9. ACTION DE BLOCAGE
    // ==========================================
    
    const _blockAccess = () => {
        // Marquer le client comme bloqué (persistance locale)
        try {
            localStorage.setItem(_BLOCK_KEY, '1');
        } catch (e) {}
        // Cookie de secours (7 jours)
        document.cookie = _BLOCK_COOKIE + '=1; Max-Age=' + (7 * 24 * 3600) + '; Path=/';
        
        // Logger l'incident
        _logCopyAttempt();
        
        // Rediriger immédiatement vers la page de blocage
        window.location.href = _BLOCK_PAGE;
    };
    
    // ==========================================
    // 10. PROTECTION CONTRE VIEW SOURCE
    // ==========================================
    
    // Empêcher l'accès au source via navigateur
    window.addEventListener('beforeunload', function(e) {
        // Détecter si c'est pour sauvegarder
        if (e.returnValue === undefined) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
    
    // ==========================================
    // 11. PROTECTION CSS (Obfuscation)
    // ==========================================
    
    // Injecter des styles pour rendre le code difficile à lire
    const _style = document.createElement('style');
    _style.textContent = `
        * {
            -webkit-user-select: none !important;
            -moz-user-select: none !important;
            -ms-user-select: none !important;
            user-select: none !important;
            -webkit-touch-callout: none !important;
        }
        body {
            -webkit-tap-highlight-color: transparent;
        }
        img {
            -webkit-user-drag: none;
            -khtml-user-drag: none;
            -moz-user-drag: none;
            -o-user-drag: none;
            user-drag: none;
            pointer-events: none;
        }
    `;
    document.head.appendChild(_style);
    
    // ==========================================
    // 12. PROTECTION CONTRE IFRAME
    // ==========================================
    
    // Empêcher l'intégration dans iframe
    if (window.top !== window.self) {
        window.top.location = window.self.location;
    }
    
    // ==========================================
    // 13. DÉTECTION DE MODIFICATION DU CODE
    // ==========================================
    
    // Vérifier l'intégrité du DOM périodiquement
    let _originalHTML = null;
    
    // Initialiser après que le DOM soit complètement chargé
    const _initDOMCheck = () => {
        if (document.documentElement && document.documentElement.outerHTML) {
            _originalHTML = document.documentElement.outerHTML.substring(0, 1000);
        }
    };
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', _initDOMCheck);
    } else {
        _initDOMCheck();
    }
    
    setInterval(() => {
        if (document.documentElement && document.documentElement.outerHTML) {
            const _currentHTML = document.documentElement.outerHTML.substring(0, 1000);
            if (_originalHTML && _currentHTML !== _originalHTML) {
                // DOM modifié - possible inspection
                _logInspectionAttempt();
                _originalHTML = _currentHTML;
            } else if (!_originalHTML) {
                _originalHTML = _currentHTML;
            }
        }
    }, 5000);
    
    // ==========================================
    // 14. PROTECTION CONTRE SCREENSHOT/SCREEN RECORDING
    // ==========================================
    
    // Détecter les tentatives de capture d'écran (partiellement efficace)
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            // Page cachée - possible screenshot
            _logCopyAttempt();
        }
    });
    
    // Protéger contre Print Screen (partiellement)
    document.addEventListener('keyup', function(e) {
        if (e.keyCode === 44) { // Print Screen
            _logCopyAttempt();
        }
    });
    
})();

