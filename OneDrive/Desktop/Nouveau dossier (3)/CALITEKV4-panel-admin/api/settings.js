import { verifyToken } from './auth-utils-simple.js';
import { Redis } from '@upstash/redis';
import { logSecurityEvent, getClientIP } from '../security-utils.js';
import { verifyMobileTelegramAccess } from '../security/mobile-telegram-guard.js';
import { applySecureCORS, getCORSHeaders } from '../utils/cors-secure.js';

const redis = new Redis({
  url: process.env.UPSTASH_REDIS_REST_URL,
  token: process.env.UPSTASH_REDIS_REST_TOKEN,
});

/**
 * GET /api/settings - Récupère tous les settings (public)
 * POST /api/settings - Crée/met à jour un setting (authentifié)
 */
export default async function handler(req, res) {
  if (req.method === 'OPTIONS') {
    // ✅ SÉCURITÉ: CORS sécurisé
    const corsHeaders = getCORSHeaders(req);
    res.writeHead(200, corsHeaders);
    res.end();
    return;
  }

  // Vérifier CORS pour les autres méthodes
  const corsAllowed = applySecureCORS(req, res);
  if (!corsAllowed) {
    return res.status(403).json({ error: 'Origin not allowed' });
  });
    res.end();
    return;
  }

  try {
    if (req.method === 'GET') {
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
      
      res.status(200).json(allSettings);
      return;
    }

    if (req.method === 'POST' || req.method === 'PUT') {
      // Modification - nécessite authentification
      try {
        const authHeader = req.headers.authorization;
        
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
          res.status(401).json({ error: 'Token manquant' });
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

        const { key, value } = JSON.parse(body || '{}');
        
        if (!key) {
          res.status(400).json({ error: 'Clé requise' });
          return;
        }

        // Sauvegarder le setting dans Redis
        await redis.set(`settings:${key}`, value);

        res.status(200).json({ success: true, key, value });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        // Erreur silencieuse
        res.status(500).json({ error: 'Erreur serveur', details: error.message });
      }
      return;
    }

    res.status(405).json({ error: 'Méthode non supportée' });
  } catch (error) {
    console.error('Erreur settings:', error);
    res.status(500).json({ error: 'Erreur serveur', details: error.message });
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
};
