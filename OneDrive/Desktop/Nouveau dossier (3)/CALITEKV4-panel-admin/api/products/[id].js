import { verifyToken } from '../auth-utils-simple.js';
import { Redis } from '@upstash/redis';
import { logSecurityEvent, getClientIP } from '../../security-utils.js';
import { verifyMobileTelegramAccess } from '../../security/mobile-telegram-guard.js';
import { applySecureCORS, getCORSHeaders } from '../../utils/cors-secure.js';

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
    const { id } = req.query;
    const productId = Array.isArray(id) ? id[0] : id;

    if (!productId) {
      res.status(400).json({ error: 'ID produit requis' });
      return;
    }

    if (req.method === 'GET') {
      // Lecture publique
      const products = await redis.get('data:products') || [];
      const product = products.find(p => p.id === parseInt(productId) || p.id === productId || String(p.id) === String(productId));

      if (!product) {
        res.status(404).json({ error: 'Produit non trouvé' });
        return;
      }

      res.status(200).json(product);
      return;
    }

    if (req.method === 'PUT') {
      // Mise à jour - nécessite authentification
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

        const updateData = JSON.parse(body || '{}');
        const products = await redis.get('data:products') || [];
        const productIndex = products.findIndex(p => p.id === parseInt(productId) || p.id === productId || String(p.id) === String(productId));

        if (productIndex === -1) {
          res.status(404).json({ error: 'Produit non trouvé' });
          return;
        }

        // Mettre à jour le produit
        products[productIndex] = {
          ...products[productIndex],
          ...updateData,
          id: products[productIndex].id, // Garder l'ID original
          updatedAt: new Date().toISOString(),
        };

        await redis.set('data:products', products);

        res.status(200).json({ success: true, product: products[productIndex] });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur mise à jour produit:', error);
        res.status(500).json({ error: 'Erreur serveur', details: error.message });
      }
      return;
    }

    if (req.method === 'DELETE') {
      // Suppression - nécessite authentification
      try {
        const authHeader = req.headers.authorization;
        
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
          res.status(401).json({ error: 'Token manquant' });
          return;
        }

        const token = authHeader.substring(7);
        const decoded = verifyToken(token);
        req.user = decoded;

        const products = await redis.get('data:products') || [];
        const productIndex = products.findIndex(p => p.id === parseInt(productId) || p.id === productId || String(p.id) === String(productId));

        if (productIndex === -1) {
          res.status(404).json({ error: 'Produit non trouvé' });
          return;
        }

        products.splice(productIndex, 1);
        await redis.set('data:products', products);

        res.status(200).json({ success: true });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur suppression produit:', error);
        res.status(500).json({ error: 'Erreur serveur', details: error.message });
      }
      return;
    }

    res.status(405).json({ error: 'Méthode non supportée' });
  } catch (error) {
    console.error('Erreur products/[id]:', error);
    res.status(500).json({ error: 'Erreur serveur', details: error.message });
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
};
