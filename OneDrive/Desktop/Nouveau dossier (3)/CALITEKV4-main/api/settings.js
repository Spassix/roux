import { verifyToken } from './auth-utils-simple.js';
import { Redis } from '@upstash/redis';
import { applySecureCORS, getCORSHeaders } from './utils/secure-cors.js';
import { verifyMobileTelegramAccess } from './security/mobile-telegram-guard.js';
import { logSecurityEvent, getClientIP } from './security-utils.js';
import { sendSecureResponse } from './security/response-protection.js';

const redis = new Redis({
  url: process.env.UPSTASH_REDIS_REST_URL,
  token: process.env.UPSTASH_REDIS_REST_TOKEN,
});

/**
 * GET /api/settings - Récupère tous les settings (public)
 * POST /api/settings - Crée/met à jour un setting (authentifié)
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
          endpoint: '/api/settings',
          ip: getClientIP(req)
        }, req);
        return sendSecureResponse(res, {
          error: 'Forbidden',
          message: 'Accès réservé aux applications mobiles et Telegram uniquement'
        }, 403, { obfuscate: true, noCache: true });
      }

      // Lecture publique - retourner tous les settings
      const settingsKeys = [
        'colors', 'events', 'loading', 'general', 'typography',
        'banner', 'config', 'cart_services', 'socials', 'reviews',
        'payments', 'productModal', 'farmsEnabled'
      ];
      
      const allSettings = {};
      
      for (const key of settingsKeys) {
        const value = await redis.get(`settings:${key}`);
        if (value !== null && value !== undefined) {
          allSettings[key] = value;
        }
      }
      
      // ✅ SÉCURITÉ: Réponse protégée
      sendSecureResponse(res, allSettings, 200, {
        obfuscate: false, // Settings peuvent être visibles
        noCache: true,
        antiInspection: true
      });
      return;
    }

    if (req.method === 'POST' || req.method === 'PUT') {
      // ✅ SÉCURITÉ: Vérifier l'accès mobile/Telegram
      const accessCheck = await verifyMobileTelegramAccess(req);
      if (!accessCheck.allowed) {
        await logSecurityEvent('unauthorized_device_post', {
          reason: accessCheck.reason,
          device: accessCheck.device,
          endpoint: '/api/settings',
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

        const { key, value } = JSON.parse(body || '{}');
        
        if (!key) {
          return sendSecureResponse(res, { error: 'Clé requise' }, 400, {
            obfuscate: true,
            noCache: true
          });
        }

        // Sauvegarder le setting dans Redis
        await redis.set(`settings:${key}`, value);

        // ✅ SÉCURITÉ: Réponse protégée
        sendSecureResponse(res, { success: true, key, value }, 200, {
          obfuscate: true, // Obfusquer les valeurs sensibles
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
        console.error('Erreur settings:', error);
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
    console.error('Erreur settings:', error);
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
