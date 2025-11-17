import { verifyToken } from './auth-utils-simple.js';
import { Redis } from '@upstash/redis';
import { readFileSync } from 'fs';
import { join } from 'path';
import { logSecurityEvent, getClientIP } from '../security-utils.js';
import { verifyMobileTelegramAccess } from '../security/mobile-telegram-guard.js';
import { applySecureCORS, getCORSHeaders } from '../utils/cors-secure.js';

const redis = new Redis({
  url: process.env.UPSTASH_REDIS_REST_URL,
  token: process.env.UPSTASH_REDIS_REST_TOKEN,
});

/**
 * Initialise les farms depuis le fichier JSON
 */
function loadDefaultFarms() {
  try {
    const filePath = join(process.cwd(), 'api', 'data', 'farms.json');
    const data = readFileSync(filePath, 'utf8');
    const parsed = JSON.parse(data);
    return Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    // Fichier n'existe pas ou erreur de parsing - retourner tableau vide
    return [];
  }
}

/**
 * GET /api/farms - Liste toutes les farms (public)
 * POST /api/farms - Crée une farm (authentifié)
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
  }

  try {
    if (req.method === 'GET') {
      // Lecture publique - pas besoin d'authentification
      let farms = await redis.get('data:farms');
      
      // S'assurer que farms est un tableau valide
      if (!farms || !Array.isArray(farms) || farms.length === 0) {
        // Essayer de charger depuis les clés individuelles farm:*
        try {
          const farmKeys = await redis.keys('farm:*');
          if (farmKeys && farmKeys.length > 0) {
            const farmValues = await redis.mget(...farmKeys);
            farms = farmValues
              .map((val) => {
                try {
                  return typeof val === 'string' ? JSON.parse(val) : val;
                } catch {
                  return null;
                }
              })
              .filter(f => f !== null && f.id);
            
            // Si on a trouvé des farms, les sauvegarder dans data:farms
            if (farms.length > 0) {
              await redis.set('data:farms', farms);
            }
          }
        } catch (error) {
          console.error('Erreur lors de la récupération depuis farm:*:', error);
        }
        
        // Si toujours vide, essayer de charger depuis le fichier JSON par défaut
        if (!farms || !Array.isArray(farms) || farms.length === 0) {
          farms = loadDefaultFarms();
        }
        
        // Toujours s'assurer que c'est un tableau
        if (!Array.isArray(farms)) {
          farms = [];
        }
        
        // Sauvegarder dans Redis même si c'est vide (pour éviter de recharger à chaque fois)
        await redis.set('data:farms', farms);
      }
      
      // Garantir qu'on retourne toujours un tableau
      if (!Array.isArray(farms)) {
        farms = [];
      }
      
      res.status(200).json(farms);
      return;
    }

    if (req.method === 'POST') {
      // Création - nécessite authentification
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

        let farmData;
        try {
          farmData = JSON.parse(body || '{}');
        } catch (parseError) {
          res.status(400).json({ error: 'Format JSON invalide' });
          return;
        }

        // Validation
        if (!farmData.name) {
          res.status(400).json({ error: 'Nom requis' });
          return;
        }

        // Charger les farms existantes
        let farms = await redis.get('data:farms') || [];
        if (!farms || farms.length === 0) {
          farms = loadDefaultFarms();
        }

        // Vérifier si la farm existe déjà
        const exists = farms.find(f => f.name.toLowerCase() === farmData.name.toLowerCase());

        if (exists) {
          res.status(409).json({ error: 'Une farm avec ce nom existe déjà' });
          return;
        }

        // Créer la nouvelle farm
        const newFarm = {
          id: farmData.id || Date.now(),
          name: farmData.name,
          createdAt: farmData.createdAt || new Date().toISOString(),
        };

        farms.push(newFarm);
        await redis.set('data:farms', farms);

        res.status(201).json({ success: true, farm: newFarm });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur création farm:', error);
        res.status(500).json({ 
          error: 'Erreur serveur', 
          details: process.env.NODE_ENV === 'development' ? error.message : undefined 
        });
      }
      return;
    }

    if (req.method === 'PUT') {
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

        let farmData;
        try {
          farmData = JSON.parse(body || '{}');
        } catch (parseError) {
          res.status(400).json({ error: 'Format JSON invalide' });
          return;
        }

        if (!farmData.id) {
          res.status(400).json({ error: 'ID requis' });
          return;
        }

        let farms = await redis.get('data:farms') || [];
        const index = farms.findIndex(f => f.id === farmData.id);

        if (index === -1) {
          res.status(404).json({ error: 'Farm non trouvée' });
          return;
        }

        farms[index] = { ...farms[index], ...farmData };
        await redis.set('data:farms', farms);

        res.status(200).json({ success: true, farm: farms[index] });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur modification farm:', error);
        res.status(500).json({ 
          error: 'Erreur serveur', 
          details: process.env.NODE_ENV === 'development' ? error.message : undefined 
        });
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

        let body = '';
        await new Promise(resolve => {
          req.on('data', chunk => (body += chunk));
          req.on('end', resolve);
        });

        let parsedBody;
        try {
          parsedBody = JSON.parse(body || '{}');
        } catch (parseError) {
          res.status(400).json({ error: 'Format JSON invalide' });
          return;
        }
        const { id } = parsedBody;

        if (!id) {
          res.status(400).json({ error: 'ID requis' });
          return;
        }

        let farms = await redis.get('data:farms') || [];
        const filtered = farms.filter(f => f.id !== id);

        if (filtered.length === farms.length) {
          res.status(404).json({ error: 'Farm non trouvée' });
          return;
        }

        await redis.set('data:farms', filtered);

        res.status(200).json({ success: true });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur suppression farm:', error);
        res.status(500).json({ 
          error: 'Erreur serveur', 
          details: process.env.NODE_ENV === 'development' ? error.message : undefined 
        });
      }
      return;
    }

    res.status(405).json({ error: 'Méthode non supportée' });
  } catch (error) {
    console.error('Erreur farms:', error);
    res.status(500).json({ 
      error: 'Erreur serveur', 
      details: process.env.NODE_ENV === 'development' ? error.message : undefined 
    });
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
};
