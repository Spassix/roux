import { Redis } from '@upstash/redis';
import { logSecurityEvent, getClientIP } from '../security-utils.js';
import { verifyMobileTelegramAccess } from '../security/mobile-telegram-guard.js';
import { applySecureCORS, getCORSHeaders } from '../utils/cors-secure.js';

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

  // CORS preflight
  if (method === 'OPTIONS') {
    res.writeHead(200, {  });
    res.end();
    return;
  }

  try {
    const storageKey = 'data:messages.json';

    if (method === 'GET') {
      const redis = Redis.fromEnv();
      let messages = await redis.get(storageKey);
      
      // Fallback: vérifier l'ancienne clé pour migration UNIQUEMENT si la clé n'existe pas du tout
      // Ne pas restaurer si c'est un tableau vide (messages supprimés)
      if (messages === null || messages === undefined) {
        const oldKey = 'data:messages';
        const oldMessages = await redis.get(oldKey);
        if (oldMessages && Array.isArray(oldMessages) && oldMessages.length > 0) {
          // Migrer vers la nouvelle clé
          await redis.set(storageKey, oldMessages);
          messages = oldMessages;
        }
      }
      
      // S'assurer que messages est un tableau
      if (!Array.isArray(messages)) {
        messages = [];
      }
      
      res.status(200).json(messages);
      return;
    }

    if (method === 'POST') {
      let body = '';
      await new Promise(resolve => {
        req.on('data', chunk => (body += chunk));
        req.on('end', resolve);
      });

      const data = JSON.parse(body || '{}');
      const { telegramUsername, message } = data;

      if (!telegramUsername || !message) {
        res.status(400).json({ error: 'Nom d\'utilisateur Telegram et message requis' });
        return;
      }

      // Charger les messages existants
      const redis = Redis.fromEnv();
      let existingMessages = await redis.get(storageKey);
      
      // Fallback: vérifier l'ancienne clé pour migration UNIQUEMENT si la clé n'existe pas du tout
      // Ne pas restaurer si c'est un tableau vide (messages supprimés)
      if (existingMessages === null || existingMessages === undefined) {
        const oldKey = 'data:messages';
        const oldMessages = await redis.get(oldKey);
        if (oldMessages && Array.isArray(oldMessages) && oldMessages.length > 0) {
          // Migrer vers la nouvelle clé
          await redis.set(storageKey, oldMessages);
          existingMessages = oldMessages;
        }
      }
      
      // S'assurer que existingMessages est un tableau
      if (!Array.isArray(existingMessages)) {
        existingMessages = [];
      }

      // Ajouter le nouveau message
      const newMessage = {
        id: Date.now(),
        telegramUsername: telegramUsername.trim(),
        message: message.trim(),
        read: false,
        createdAt: new Date().toISOString()
      };

      const updatedMessages = [...existingMessages, newMessage];

      // Sauvegarder dans Redis
      await redis.set(storageKey, updatedMessages);

      res.status(200).json({ success: true, message: 'Message envoyé avec succès' });
      return;
    }

    res.status(405).json({ error: 'Méthode non supportée' });
  } catch (err) {
    console.error('Erreur API messages:', err);
    res.writeHead(500, { 'Content-Type': 'application/json',  });
    res.end(JSON.stringify({ error: 'Erreur serveur', details: String(err && err.message ? err.message : err) }));
  }
}

export const config = {
  api: {
    bodyParser: false
  }
};

