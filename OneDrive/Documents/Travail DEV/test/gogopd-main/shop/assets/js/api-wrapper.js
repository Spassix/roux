/**
 * Wrapper API Obfusqué
 * Masque les vrais endpoints et ajoute des tokens de sécurité
 */

(function() {
    'use strict';
    
    // Mapping obfusqué (doit correspondre à api/proxy.php)
    const endpointMap = {
        'products': 'a1b2c3',
        'categories': 'd4e5f6',
        'farms': 'g7h8i9',
        'settings': 'j0k1l2',
        'reviews': 'm3n4o5',
        'promos': 'p6q7r8',
        'cart': 's9t0u1',
        'orders': 'v2w3x4',
        'socials': 'y5z6a7',
        'loading_page': 'b8c9d0'
    };
    
    // Récupérer le token de session
    let apiToken = null;
    
    function getApiToken() {
        if (apiToken) {
            return apiToken;
        }
        
        // Récupérer le token depuis le serveur (endpoint obfusqué)
        fetch('/api/t.php', {
            method: 'GET',
            credentials: 'include'
        })
        .then(response => response.json())
        .then(data => {
            if (data.token) {
                apiToken = data.token;
                // Stocker dans sessionStorage pour persistance
                try {
                    sessionStorage.setItem('api_token', apiToken);
                } catch(e) {}
            }
        })
        .catch(() => {
            // En cas d'erreur, utiliser le token depuis sessionStorage si disponible
            try {
                apiToken = sessionStorage.getItem('api_token');
            } catch(e) {}
        });
        
        return apiToken;
    }
    
    // Fonction principale pour appeler les APIs
    function callAPI(endpoint, options = {}) {
        const obfuscatedEndpoint = endpointMap[endpoint];
        
        if (!obfuscatedEndpoint) {
            return Promise.reject(new Error('Endpoint invalide'));
        }
        
        const method = options.method || 'GET';
        const body = options.body || null;
        const useProxy = options.useProxy !== false; // Utiliser le proxy par défaut
        
        let url;
        let headers = {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
        
        if (useProxy) {
            // Utiliser le proxy obfusqué
            url = '/api/proxy.php?e=' + obfuscatedEndpoint;
            
            // Endpoints publics qui n'ont pas besoin de token en GET
            const publicEndpoints = ['loading_page', 'categories', 'socials', 'products'];
            const needsToken = method !== 'GET' || !publicEndpoints.includes(endpoint);
            
            // Ajouter le token si nécessaire
            if (needsToken) {
                const token = getApiToken();
                if (token) {
                    headers['X-Request-Token'] = token;
                }
            }
            
            // Ajouter les paramètres GET si nécessaire
            if (options.params && method === 'GET') {
                const params = new URLSearchParams(options.params);
                url += '&' + params.toString();
            }
        } else {
            // Fallback vers l'endpoint direct (pour compatibilité)
            url = '/api/' + endpoint + '.php';
            if (options.params && method === 'GET') {
                const params = new URLSearchParams(options.params);
                url += '?' + params.toString();
            }
        }
        
        const fetchOptions = {
            method: method,
            headers: headers,
            credentials: 'include'
        };
        
        if (body && method !== 'GET') {
            if (typeof body === 'object') {
                fetchOptions.body = JSON.stringify(body);
            } else {
                fetchOptions.body = body;
            }
        }
        
        return fetch(url, fetchOptions)
            .then(response => {
                if (!response.ok) {
                    return response.json().then(err => {
                        throw new Error(err.error || 'Erreur API');
                    });
                }
                return response.json();
            })
            .catch(error => {
                console.error('API Error:', error);
                throw error;
            });
    }
    
    // API publique
    window.API = {
        // Produits
        getProducts: (params) => callAPI('products', { method: 'GET', params }),
        getProduct: (id) => callAPI('products', { method: 'GET', params: { id } }),
        
        // Catégories
        getCategories: () => callAPI('categories', { method: 'GET' }),
        
        // Fermes
        getFarms: () => callAPI('farms', { method: 'GET' }),
        
        // Panier
        getCart: () => callAPI('cart', { method: 'GET' }),
        addToCart: (data) => callAPI('cart', { method: 'POST', body: data }),
        updateCart: (data) => callAPI('cart', { method: 'PUT', body: data }),
        removeFromCart: (index) => callAPI('cart', { method: 'DELETE', params: { index } }),
        clearCart: () => callAPI('cart', { method: 'DELETE' }),
        
        // Commandes
        createOrder: (data) => callAPI('orders', { method: 'POST', body: data }),
        
        // Promos
        checkPromo: (code) => callAPI('promos', { method: 'GET', params: { code } }),
        
        // Avis
        getReviews: () => callAPI('reviews', { method: 'GET' }),
        createReview: (data) => callAPI('reviews', { method: 'POST', body: data }),
        
        // Loading page
        getLoadingConfig: () => callAPI('loading_page', { method: 'GET' }),
        
        // Socials
        getSocials: () => callAPI('socials', { method: 'GET' }),
        
        // Méthode générique
        call: callAPI
    };
    
    // Initialiser le token au chargement
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', getApiToken);
    } else {
        getApiToken();
    }
})();

