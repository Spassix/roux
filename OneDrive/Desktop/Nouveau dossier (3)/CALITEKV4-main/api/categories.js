import { verifyToken } from './auth-utils-simple.js';
import { Redis } from '@upstash/redis';
import { readFileSync } from 'fs';
import { join } from 'path';
import { applySecureCORS, getCORSHeaders } from './utils/secure-cors.js';
import { verifyMobileTelegramAccess } from './security/mobile-telegram-guard.js';
import { logSecurityEvent, getClientIP } from './security-utils.js';
import { sendSecureResponse } from './security/response-protection.js';

const redis = new Redis({
  url: process.env.UPSTASH_REDIS_REST_URL,
  token: process.env.UPSTASH_REDIS_REST_TOKEN,
});

/**
 * Initialise les catégories depuis le fichier JSON
 */
function loadDefaultCategories() {
  try {
    const filePath = join(process.cwd(), 'api', 'data', 'categories.json');
    const data = readFileSync(filePath, 'utf8');
    const parsed = JSON.parse(data);
    return Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    // Fichier n'existe pas ou erreur de parsing - retourner tableau vide
    return [];
  }
}

/**
 * GET /api/categories - Liste toutes les catégories (public)
 * POST /api/categories - Crée une catégorie (authentifié)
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
      // ✅ SÉCURITÉ: Vérifier l'accès mobile/Telegram
      const accessCheck = await verifyMobileTelegramAccess(req);
      if (!accessCheck.allowed) {
        await logSecurityEvent('unauthorized_device_api_access', {
          reason: accessCheck.reason,
          device: accessCheck.device,
          endpoint: '/api/categories',
          ip: getClientIP(req)
        }, req);
        return sendSecureResponse(res, {
          error: 'Forbidden',
          message: 'Accès réservé aux applications mobiles et Telegram uniquement'
        }, 403, { obfuscate: true, noCache: true });
      }

      // Lecture publique - pas besoin d'authentification
      let categories = await redis.get('data:categories');
      
      // S'assurer que categories est un tableau valide
      if (!categories || !Array.isArray(categories) || categories.length === 0) {
        // Essayer de charger depuis les clés individuelles category:*
        try {
          const categoryKeys = await redis.keys('category:*');
          if (categoryKeys && categoryKeys.length > 0) {
            const categoryValues = await redis.mget(...categoryKeys);
            categories = categoryValues
              .map((val) => {
                try {
                  return typeof val === 'string' ? JSON.parse(val) : val;
                } catch {
                  return null;
                }
              })
              .filter(c => c !== null && c.id);
            
            // Si on a trouvé des catégories, les sauvegarder dans data:categories
            if (categories.length > 0) {
              await redis.set('data:categories', categories);
            }
          }
        } catch (error) {
          console.error('Erreur lors de la récupération depuis category:*:', error);
        }
        
        // Si toujours vide, essayer de charger depuis le fichier JSON par défaut
        if (!categories || !Array.isArray(categories) || categories.length === 0) {
          categories = loadDefaultCategories();
        }
        
        // Toujours s'assurer que c'est un tableau
        if (!Array.isArray(categories)) {
          categories = [];
        }
        
        // Sauvegarder dans Redis même si c'est vide (pour éviter de recharger à chaque fois)
        await redis.set('data:categories', categories);
      }
      
      // Garantir qu'on retourne toujours un tableau
      if (!Array.isArray(categories)) {
        categories = [];
      }
      
      // ✅ SÉCURITÉ: Réponse protégée
      sendSecureResponse(res, categories, 200, {
        obfuscate: false, // Catégories peuvent être visibles
        noCache: true,
        antiInspection: true
      });
      return;
    }

    if (req.method === 'POST') {
      // ✅ SÉCURITÉ: Vérifier l'accès mobile/Telegram
      const accessCheck = await verifyMobileTelegramAccess(req);
      if (!accessCheck.allowed) {
        await logSecurityEvent('unauthorized_device_post', {
          reason: accessCheck.reason,
          device: accessCheck.device,
          endpoint: '/api/categories',
          ip: getClientIP(req)
        }, req);
        return sendSecureResponse(res, {
          error: 'Forbidden',
          message: 'Accès réservé aux applications mobiles et Telegram uniquement'
        }, 403, { obfuscate: true, noCache: true });
      }

      // Création - nécessite authentification
      try {
        const authHeader = req.headers.authorization;
        
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
          return sendSecureResponse(res, { error: 'Token manquant' }, 401, {
            obfuscate: true,
            noCache: true
          });
        }

        const token = authHeader.substring(7);
        const decoded = verifyToken(token);
        req.user = decoded;

        let body = '';
        await new Promise(resolve => {
          req.on('data', chunk => (body += chunk));
          req.on('end', resolve);
        });

        const categoryData = JSON.parse(body || '{}');

        // Validation
        if (!categoryData.name) {
          return sendSecureResponse(res, { error: 'Nom requis' }, 400, {
            obfuscate: true,
            noCache: true
          });
        }

        // Charger les catégories existantes
        let categories = await redis.get('data:categories') || [];
        if (!categories || categories.length === 0) {
          categories = loadDefaultCategories();
        }

        // Vérifier si la catégorie existe déjà
        const exists = categories.find(c => c.name.toLowerCase() === categoryData.name.toLowerCase());

        if (exists) {
          return sendSecureResponse(res, { error: 'Une catégorie avec ce nom existe déjà' }, 409, {
            obfuscate: true,
            noCache: true
          });
        }

        // Créer la nouvelle catégorie
        const newCategory = {
          id: categoryData.id || Date.now(),
          name: categoryData.name,
          createdAt: categoryData.createdAt || new Date().toISOString(),
        };

        categories.push(newCategory);
        await redis.set('data:categories', categories);

        // ✅ SÉCURITÉ: Réponse protégée
        sendSecureResponse(res, { success: true, category: newCategory }, 201, {
          obfuscate: true,
          noCache: true,
          antiInspection: true
        });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          return sendSecureResponse(res, { error: error.message || 'Non autorisé' }, 401, {
            obfuscate: true,
            noCache: true
          });
        }
        console.error('Erreur création catégorie:', error);
        return sendSecureResponse(res, { error: 'Erreur serveur', details: error.message }, 500, {
          obfuscate: true,
          noCache: true
        });
      }
      return;
    }

    if (req.method === 'PUT') {
      // ✅ SÉCURITÉ: Vérifier l'accès mobile/Telegram
      const accessCheck = await verifyMobileTelegramAccess(req);
      if (!accessCheck.allowed) {
        await logSecurityEvent('unauthorized_device_put', {
          reason: accessCheck.reason,
          device: accessCheck.device,
          endpoint: '/api/categories',
          ip: getClientIP(req)
        }, req);
        return sendSecureResponse(res, {
          error: 'Forbidden',
          message: 'Accès réservé aux applications mobiles et Telegram uniquement'
        }, 403, { obfuscate: true, noCache: true });
      }

      // Modification - nécessite authentification
      try {
        const authHeader = req.headers.authorization;
        
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
          return sendSecureResponse(res, { error: 'Token manquant' }, 401, {
            obfuscate: true,
            noCache: true
          });
        }

        const token = authHeader.substring(7);
        const decoded = verifyToken(token);
        req.user = decoded;

        let body = '';
        await new Promise(resolve => {
          req.on('data', chunk => (body += chunk));
          req.on('end', resolve);
        });

        const categoryData = JSON.parse(body || '{}');

        if (!categoryData.id) {
          return sendSecureResponse(res, { error: 'ID requis' }, 400, {
            obfuscate: true,
            noCache: true
          });
        }

        let categories = await redis.get('data:categories') || [];
        const index = categories.findIndex(c => c.id === categoryData.id);

        if (index === -1) {
          return sendSecureResponse(res, { error: 'Catégorie non trouvée' }, 404, {
            obfuscate: true,
            noCache: true
          });
        }

        categories[index] = { ...categories[index], ...categoryData };
        await redis.set('data:categories', categories);

        // ✅ SÉCURITÉ: Réponse protégée
        sendSecureResponse(res, { success: true, category: categories[index] }, 200, {
          obfuscate: true,
          noCache: true,
          antiInspection: true
        });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          return sendSecureResponse(res, { error: error.message || 'Non autorisé' }, 401, {
            obfuscate: true,
            noCache: true
          });
        }
        console.error('Erreur modification catégorie:', error);
        return sendSecureResponse(res, { error: 'Erreur serveur', details: error.message }, 500, {
          obfuscate: true,
          noCache: true
        });
      }
      return;
    }

    if (req.method === 'DELETE') {
      // ✅ SÉCURITÉ: Vérifier l'accès mobile/Telegram
      const accessCheck = await verifyMobileTelegramAccess(req);
      if (!accessCheck.allowed) {
        await logSecurityEvent('unauthorized_device_delete', {
          reason: accessCheck.reason,
          device: accessCheck.device,
          endpoint: '/api/categories',
          ip: getClientIP(req)
        }, req);
        return sendSecureResponse(res, {
          error: 'Forbidden',
          message: 'Accès réservé aux applications mobiles et Telegram uniquement'
        }, 403, { obfuscate: true, noCache: true });
      }

      // Suppression - nécessite authentification
      try {
        const authHeader = req.headers.authorization;
        
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
          return sendSecureResponse(res, { error: 'Token manquant' }, 401, {
            obfuscate: true,
            noCache: true
          });
        }

        const token = authHeader.substring(7);
        const decoded = verifyToken(token);
        req.user = decoded;

        let body = '';
        await new Promise(resolve => {
          req.on('data', chunk => (body += chunk));
          req.on('end', resolve);
        });

        const { id } = JSON.parse(body || '{}');

        if (!id) {
          return sendSecureResponse(res, { error: 'ID requis' }, 400, {
            obfuscate: true,
            noCache: true
          });
        }

        let categories = await redis.get('data:categories') || [];
        const filtered = categories.filter(c => c.id !== id);

        if (filtered.length === categories.length) {
          return sendSecureResponse(res, { error: 'Catégorie non trouvée' }, 404, {
            obfuscate: true,
            noCache: true
          });
        }

        await redis.set('data:categories', filtered);

        // ✅ SÉCURITÉ: Réponse protégée
        sendSecureResponse(res, { success: true }, 200, {
          obfuscate: true,
          noCache: true,
          antiInspection: true
        });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          return sendSecureResponse(res, { error: error.message || 'Non autorisé' }, 401, {
            obfuscate: true,
            noCache: true
          });
        }
        console.error('Erreur suppression catégorie:', error);
        return sendSecureResponse(res, { error: 'Erreur serveur', details: error.message }, 500, {
          obfuscate: true,
          noCache: true
        });
      }
      return;
    }

    sendSecureResponse(res, { error: 'Méthode non supportée' }, 405, {
      obfuscate: true,
      noCache: true
    });
  } catch (error) {
    console.error('Erreur categories:', error);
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
