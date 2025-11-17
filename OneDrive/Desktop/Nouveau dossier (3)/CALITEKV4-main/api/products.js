import { verifyToken } from './auth-utils-simple.js';
import { Redis } from '@upstash/redis';
import { readFileSync } from 'fs';
import { join } from 'path';
import { applySecureCORS, getCORSHeaders } from './utils/secure-cors.js';
import { verifyMobileTelegramAccess } from './security/mobile-telegram-guard.js';
import { logSecurityEvent, getClientIP } from './security-utils.js';
import { sendSecureResponse, setNoCacheHeaders } from './security/response-protection.js';

const redis = new Redis({
  url: process.env.UPSTASH_REDIS_REST_URL,
  token: process.env.UPSTASH_REDIS_REST_TOKEN,
});

/**
 * Initialise les produits depuis le fichier JSON
 */
function loadDefaultProducts() {
  try {
    const filePath = join(process.cwd(), 'api', 'data', 'products.json');
    const data = readFileSync(filePath, 'utf8');
    const parsed = JSON.parse(data);
    return Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    // Fichier n'existe pas ou erreur de parsing - retourner tableau vide
    return [];
  }
}

/**
 * GET /api/products - Liste tous les produits (public)
 * POST /api/products - Crée un produit (authentifié)
 */
export default async function handler(req, res) {
  // ✅ SÉCURITÉ: CORS sécurisé
  if (req.method === 'OPTIONS') {
    const corsHeaders = getCORSHeaders(req);
    res.writeHead(200, corsHeaders);
    res.end();
    return;
  }

  // Vérifier CORS pour les autres méthodes
  const corsAllowed = applySecureCORS(req, res);
  if (!corsAllowed) {
    return res.status(403).json({ error: 'Origin not allowed' });
  }

  try {
    if (req.method === 'GET') {
      // ✅ SÉCURITÉ: Vérifier l'accès mobile/Telegram (même pour GET public)
      const accessCheck = await verifyMobileTelegramAccess(req);
      if (!accessCheck.allowed) {
        await logSecurityEvent('unauthorized_device_api_access', {
          reason: accessCheck.reason,
          device: accessCheck.device,
          endpoint: '/api/products',
          ip: getClientIP(req)
        }, req);
        return res.status(403).json({
          error: 'Forbidden',
          message: 'Accès réservé aux applications mobiles et Telegram uniquement'
        });
      }
      
      // Lecture publique - pas besoin d'authentification
      let products = await redis.get('data:products');
      
      // S'assurer que products est un tableau valide
      if (!products || !Array.isArray(products) || products.length === 0) {
        // Essayer de charger depuis les clés individuelles product:*
        try {
          const productKeys = await redis.keys('product:*');
          if (productKeys && productKeys.length > 0) {
            const productValues = await redis.mget(...productKeys);
            products = productValues
              .map((val, idx) => {
                try {
                  return typeof val === 'string' ? JSON.parse(val) : val;
                } catch {
                  return null;
                }
              })
              .filter(p => p !== null && p.id);
            
            // Si on a trouvé des produits, les sauvegarder dans data:products
            if (products.length > 0) {
              await redis.set('data:products', products);
            }
          }
        } catch (error) {
          console.error('Erreur lors de la récupération depuis product:*:', error);
        }
        
        // Si toujours vide, essayer de charger depuis le fichier JSON par défaut
        if (!products || !Array.isArray(products) || products.length === 0) {
          products = loadDefaultProducts();
        }
        
        // Toujours s'assurer que c'est un tableau
        if (!Array.isArray(products)) {
          products = [];
        }
        
        // Sauvegarder dans Redis même si c'est vide (pour éviter de recharger à chaque fois)
        await redis.set('data:products', products);
      }
      
      // Garantir qu'on retourne toujours un tableau
      if (!Array.isArray(products)) {
        products = [];
      }
      
      // ✅ SÉCURITÉ: Réponse protégée (pas de cache, obfuscation)
      // Appliquer CORS d'abord
      const corsHeaders = getCORSHeaders(req);
      Object.entries(corsHeaders).forEach(([key, value]) => {
        res.setHeader(key, value);
      });
      
      // Envoyer la réponse sécurisée
      sendSecureResponse(res, products, 200, {
        obfuscate: false, // Les produits peuvent être visibles (pas de données sensibles)
        noCache: true, // Empêcher le cache
        antiInspection: true // Empêcher l'inspection dans DevTools
      });
      return;
    }

    if (req.method === 'POST') {
      // Création - nécessite authentification
      try {
        const authHeader = req.headers.authorization;
        
        // ✅ SÉCURITÉ: Vérifier l'accès mobile/Telegram pour POST
        const accessCheck = await verifyMobileTelegramAccess(req);
        if (!accessCheck.allowed) {
          await logSecurityEvent('unauthorized_device_post', {
            reason: accessCheck.reason,
            device: accessCheck.device,
            endpoint: '/api/products',
            ip: getClientIP(req)
          }, req);
          const corsHeaders = getCORSHeaders(req);
          res.writeHead(403, { 'Content-Type': 'application/json', ...corsHeaders });
          res.end(JSON.stringify({ 
            error: 'Forbidden',
            message: 'Accès réservé aux applications mobiles et Telegram uniquement'
          }));
          return;
        }

        if (!authHeader || !authHeader.startsWith('Bearer ')) {
          const corsHeaders = getCORSHeaders(req);
          res.writeHead(401, { 'Content-Type': 'application/json', ...corsHeaders });
          res.end(JSON.stringify({ error: 'Token manquant' }));
          return;
        }

        const token = authHeader.substring(7);
        const decoded = verifyToken(token);
        req.user = decoded;

        let body = '';
        await new Promise(resolve => {
          req.on('data', chunk => (body += chunk));
          req.on('end', resolve);
        });

        const productData = JSON.parse(body || '{}');

        // Validation
        if (!productData.name || !productData.category) {
          res.writeHead(400, { 'Content-Type': 'application/json', ...corsHeaders });
          res.end(JSON.stringify({ error: 'Nom et catégorie requis' }));
          return;
        }

        // Charger les produits existants
        let products = await redis.get('data:products') || [];
        if (!products || products.length === 0) {
          products = loadDefaultProducts();
        }

        // Vérifier si le produit existe déjà
        const exists = products.find(
          p => p.name.toLowerCase() === productData.name.toLowerCase() &&
               p.category === productData.category
        );

        if (exists) {
          res.writeHead(409, { 'Content-Type': 'application/json', ...corsHeaders });
          res.end(JSON.stringify({ error: 'Un produit avec ce nom existe déjà dans cette catégorie' }));
          return;
        }

        // Créer le nouveau produit
        const newProduct = {
          id: productData.id || Date.now(),
          ...productData,
          createdAt: productData.createdAt || new Date().toISOString(),
        };

        products.push(newProduct);
        await redis.set('data:products', products);

        // ✅ SÉCURITÉ: Réponse protégée
        const corsHeaders = getCORSHeaders(req);
        Object.entries(corsHeaders).forEach(([key, value]) => {
          res.setHeader(key, value);
        });
        
        sendSecureResponse(res, { success: true, product: newProduct }, 201, {
          obfuscate: true, // Obfusquer les données du produit créé
          noCache: true,
          antiInspection: true
        });
      } catch (error) {
        const corsHeaders = getCORSHeaders(req);
        Object.entries(corsHeaders).forEach(([key, value]) => {
          res.setHeader(key, value);
        });
        
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          sendSecureResponse(res, { error: error.message || 'Non autorisé' }, 401, {
            obfuscate: true,
            noCache: true
          });
          return;
        }
        console.error('Erreur création produit:', error);
        sendSecureResponse(res, { error: 'Erreur serveur', details: error.message }, 500, {
          obfuscate: true,
          noCache: true
        });
      }
      return;
    }

    const corsHeaders = getCORSHeaders(req);
    Object.entries(corsHeaders).forEach(([key, value]) => {
      res.setHeader(key, value);
    });
    sendSecureResponse(res, { error: 'Méthode non supportée' }, 405, {
      obfuscate: true,
      noCache: true
    });
  } catch (error) {
    console.error('Erreur products:', error);
    const corsHeaders = getCORSHeaders(req);
    Object.entries(corsHeaders).forEach(([key, value]) => {
      res.setHeader(key, value);
    });
    sendSecureResponse(res, { error: 'Erreur serveur', details: error.message }, 500, {
      obfuscate: true,
      noCache: true
    });
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
};
