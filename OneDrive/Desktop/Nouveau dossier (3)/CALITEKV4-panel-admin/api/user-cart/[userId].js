import { Redis } from '@upstash/redis';
import { logSecurityEvent, getClientIP } from '../../security-utils.js';
import { verifyMobileTelegramAccess } from '../../security/mobile-telegram-guard.js';
import { applySecureCORS, getCORSHeaders } from '../../utils/cors-secure.js';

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
  const method = req.method || 'GET';

  if (method === 'OPTIONS') {
    res.writeHead(200, {  });
    res.end();
    return;
  }

  try {
    const { userId = '' } = req.query;
    const safeUserId = Array.isArray(userId) ? userId[0] : String(userId || '');
    
    if (!safeUserId || safeUserId.includes('..') || safeUserId.includes('/') || safeUserId.length > 100) {
      res.status(400).json({ error: 'ID utilisateur invalide' });
      return;
    }

    const storageKey = `user_cart:${safeUserId}`;

    if (method === 'GET') {
      const redis = Redis.fromEnv();
      const value = await redis.get(storageKey);
      const cart = value || [];
      res.status(200).json(cart);
      return;
    }

    if (method === 'PUT') {
      let body = '';
      await new Promise(resolve => {
        req.on('data', chunk => (body += chunk));
        req.on('end', resolve);
      });

      let parsed;
      try {
        parsed = JSON.parse(body || '[]');
      } catch (e) {
        res.status(400).json({ error: 'Données invalides' });
        return;
      }

      // Valider que c'est un tableau
      if (!Array.isArray(parsed)) {
        res.status(400).json({ error: 'Le panier doit être un tableau' });
        return;
      }

      const redis = Redis.fromEnv();
      await redis.set(storageKey, parsed);
      res.status(200).json({ success: true });
      return;
    }

    res.status(405).json({ error: 'Méthode non supportée' });
  } catch (err) {
    console.error('Erreur user-cart:', err);
    res.writeHead(500, { 'Content-Type': 'application/json',  });
    res.end(JSON.stringify({ error: 'Erreur serveur', details: String(err && err.message ? err.message : err) }));
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
  maxDuration: 60,
};

