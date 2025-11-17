import { verifyToken } from '../auth-utils-simple.js';
import { Redis } from '@upstash/redis';
import { applySecureCORS, getCORSHeaders } from '../utils/cors-secure.js';
import { verifyMobileTelegramAccess } from '../security/mobile-telegram-guard.js';
import { logSecurityEvent, getClientIP } from '../security-utils.js';

const redis = new Redis({
  url: process.env.UPSTASH_REDIS_REST_URL,
  token: process.env.UPSTASH_REDIS_REST_TOKEN,
});

/**
 * GET /api/products/[id] - Récupère un produit (public)
 * PUT /api/products/[id] - Met à jour un produit (authentifié)
 * DELETE /api/products/[id] - Supprime un produit (authentifié)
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
    const { id } = req.query;
    const productId = Array.isArray(id) ? id[0] : id;

    if (!productId) {
      return res.status(400).json({ error: 'ID produit requis' });
    }

    if (req.method === 'GET') {
      // ✅ SÉCURITÉ: Vérifier l'accès mobile/Telegram
      const accessCheck = await verifyMobileTelegramAccess(req);
      if (!accessCheck.allowed) {
        await logSecurityEvent('unauthorized_device_api_access', {
          reason: accessCheck.reason,
          device: accessCheck.device,
          endpoint: `/api/products/${productId}`,
          ip: getClientIP(req)
        }, req);
        return res.status(403).json({
          error: 'Forbidden',
          message: 'Accès réservé aux applications mobiles et Telegram uniquement'
        });
      }

      // Lecture publique
      const products = await redis.get('data:products') || [];
      const product = products.find(p => p.id === parseInt(productId) || p.id === productId || String(p.id) === String(productId));

      if (!product) {
        return res.status(404).json({ error: 'Produit non trouvé' });
      }

      return res.status(200).json(product);
    }

    if (req.method === 'PUT') {
      // ✅ SÉCURITÉ: Vérifier l'accès mobile/Telegram
      const accessCheck = await verifyMobileTelegramAccess(req);
      if (!accessCheck.allowed) {
        await logSecurityEvent('unauthorized_device_put', {
          reason: accessCheck.reason,
          device: accessCheck.device,
          endpoint: `/api/products/${productId}`,
          ip: getClientIP(req)
        }, req);
        return res.status(403).json({
          error: 'Forbidden',
          message: 'Accès réservé aux applications mobiles et Telegram uniquement'
        });
      }

      // Mise à jour - nécessite authentification
      try {
        const authHeader = req.headers.authorization;
        
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
          return res.status(401).json({ error: 'Token manquant' });
        }

        const token = authHeader.substring(7);
        const decoded = verifyToken(token);
        if (!decoded) {
          return res.status(401).json({ error: 'Token invalide ou expiré' });
        }
        req.user = decoded;

        let body = '';
        await new Promise(resolve => {
          req.on('data', chunk => (body += chunk));
          req.on('end', resolve);
        });

        const updateData = JSON.parse(body || '{}');
        const products = await redis.get('data:products') || [];
        const productIndex = products.findIndex(p => p.id === parseInt(productId) || p.id === productId || String(p.id) === String(productId));

        if (productIndex === -1) {
          return res.status(404).json({ error: 'Produit non trouvé' });
        }

        // Mettre à jour le produit
        products[productIndex] = {
          ...products[productIndex],
          ...updateData,
          id: products[productIndex].id, // Garder l'ID original
          updatedAt: new Date().toISOString(),
        };

        await redis.set('data:products', products);

        return res.status(200).json({ success: true, product: products[productIndex] });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          return res.status(401).json({ error: error.message || 'Non autorisé' });
        }
        console.error('Erreur mise à jour produit:', error);
        return res.status(500).json({ error: 'Erreur serveur', details: error.message });
      }
    }

    if (req.method === 'DELETE') {
      // ✅ SÉCURITÉ: Vérifier l'accès mobile/Telegram
      const accessCheck = await verifyMobileTelegramAccess(req);
      if (!accessCheck.allowed) {
        await logSecurityEvent('unauthorized_device_delete', {
          reason: accessCheck.reason,
          device: accessCheck.device,
          endpoint: `/api/products/${productId}`,
          ip: getClientIP(req)
        }, req);
        return res.status(403).json({
          error: 'Forbidden',
          message: 'Accès réservé aux applications mobiles et Telegram uniquement'
        });
      }

      // Suppression - nécessite authentification
      try {
        const authHeader = req.headers.authorization;
        
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
          return res.status(401).json({ error: 'Token manquant' });
        }

        const token = authHeader.substring(7);
        const decoded = verifyToken(token);
        if (!decoded) {
          return res.status(401).json({ error: 'Token invalide ou expiré' });
        }
        req.user = decoded;

        const products = await redis.get('data:products') || [];
        const productIndex = products.findIndex(p => p.id === parseInt(productId) || p.id === productId || String(p.id) === String(productId));

        if (productIndex === -1) {
          return res.status(404).json({ error: 'Produit non trouvé' });
        }

        products.splice(productIndex, 1);
        await redis.set('data:products', products);

        return res.status(200).json({ success: true });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          return res.status(401).json({ error: error.message || 'Non autorisé' });
        }
        console.error('Erreur suppression produit:', error);
        return res.status(500).json({ error: 'Erreur serveur', details: error.message });
      }
    }

    return res.status(405).json({ error: 'Méthode non supportée' });
  } catch (error) {
    console.error('Erreur products/[id]:', error);
    return res.status(500).json({ error: 'Erreur serveur', details: error.message });
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
};
