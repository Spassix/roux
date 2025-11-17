import { adminUsers } from './db.js'
import bcrypt from 'bcryptjs'
import { logSecurityEvent, getClientIP } from '../security-utils.js';
import { verifyMobileTelegramAccess } from '../security/mobile-telegram-guard.js';
import { applySecureCORS, getCORSHeaders } from '../utils/cors-secure.js';

export default async function handler(req, res) {
  // CORS Headers
  // CORS géré par applySecureCORS()
  res.setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')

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
      // Vérifier l'authentification
      // Importer verifyAuth seulement quand nécessaire (évite les problèmes de dépendance circulaire)
      const { verifyAuth } = await import('./auth-utils.js')
      const user = await verifyAuth(req)
      if (!user) {
        return res.status(401).json({ error: 'Unauthorized' })
      }
      
      const users = await adminUsers.getAll()
      // Ne pas exposer les mots de passe
      const usersWithoutPasswords = users.map(u => {
        const { password, ...rest } = u
        return rest
      })
      return res.json(usersWithoutPasswords)
    }

    if (req.method === 'POST') {
      // Seuls les admins peuvent créer des utilisateurs
      // Importer requireAdmin seulement quand nécessaire (évite les problèmes de dépendance circulaire)
      const { requireAdmin } = await import('./auth-utils.js')
      const isAdmin = await requireAdmin(req)
      if (!isAdmin) {
        return res.status(403).json({ 
          success: false,
          error: 'Seuls les administrateurs peuvent créer des utilisateurs' 
        })
      }

      const { username, password, role = 'moderator' } = req.body
      
      if (!username || !password) {
        return res.status(400).json({ error: 'Username and password are required' })
      }

      // Valider le rôle
      if (role !== 'admin' && role !== 'moderator') {
        return res.status(400).json({ error: 'Role must be "admin" or "moderator"' })
      }

      // Hash le mot de passe
      const hashedPassword = await bcrypt.hash(password, 10)
      
      const result = await adminUsers.create({
        ...req.body,
        password: hashedPassword,
        role: role
      })
      
      return res.json(result)
    }

    return res.status(405).json({ error: 'Method not allowed' })
  } catch (error) {
    console.error('Admin users API error:', error)
    return res.status(500).json({ 
      success: false,
      error: error.message || 'Internal server error' 
    })
  }
}

export const config = {
  api: {
    bodyParser: true,
  },
}
