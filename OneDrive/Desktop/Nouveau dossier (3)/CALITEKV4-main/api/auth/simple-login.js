/**
 * LOGIN ULTRA SIMPLE - Vérifie directement avec les variables d'environnement Vercel
 * AUCUNE sécurité avancée, AUCUN middleware, AUCUN blocage
 */

import jwt from 'jsonwebtoken';
import { logSecurityEvent, getClientIP } from '../../security-utils.js';
import { verifyMobileTelegramAccess } from '../../security/mobile-telegram-guard.js';
import { applySecureCORS, getCORSHeaders } from '../utils/cors-secure.js';

export default async function handler(req, res) {
  // CORS simplifié - accepte TOUT
  // CORS géré par applySecureCORS();
  res.setHeader('Access-Control-Allow-Methods', 'POST,OPTIONS');
  res.setHeader('Access-Control-Allow-Headers', '*');
  res.setHeader('Access-Control-Allow-Credentials', 'true');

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

  if (req.method !== 'POST') {
    return res.status(405).json({ error: 'Method not allowed' });
  }

  try {
    // Lire le body
    const { username, password } = req.body || {};

    // Vérifier que les champs sont fournis
    if (!username || !password) {
      return res.status(400).json({ error: 'Invalid request' });
    }

    // Récupérer les identifiants depuis les variables Vercel
    const ADMIN_USERNAME = process.env.DEFAULT_ADMIN_USERNAME;
    const ADMIN_PASSWORD = process.env.DEFAULT_ADMIN_PASSWORD;
    const JWT_SECRET = process.env.JWT_SECRET;

    // Vérifier que les variables sont configurées
    if (!ADMIN_USERNAME || !ADMIN_PASSWORD || !JWT_SECRET) {
      return res.status(500).json({ error: 'Server error' });
    }

    // VÉRIFICATION SIMPLE : username ET password doivent correspondre EXACTEMENT
    const usernameMatch = username.trim() === ADMIN_USERNAME.trim();
    const passwordMatch = password === ADMIN_PASSWORD;

    if (!usernameMatch || !passwordMatch) {
      return res.status(401).json({ error: 'Invalid credentials' });
    }

    // Générer le token JWT
    const token = jwt.sign(
      { 
        userId: 'admin_main',
        username: ADMIN_USERNAME,
        role: 'admin',
        iat: Math.floor(Date.now() / 1000)
      },
      JWT_SECRET,
      { expiresIn: '7d' }
    );

    // Générer le refresh token
    const refreshToken = jwt.sign(
      { 
        userId: 'admin_main',
        type: 'refresh',
      },
      JWT_SECRET,
      { expiresIn: '30d' }
    );

    return res.status(200).json({
      success: true,
      accessToken: token,
      refreshToken: refreshToken,
      user: {
        id: 'admin_main',
        username: ADMIN_USERNAME,
        role: 'admin'
      }
    });

  } catch (error) {
    return res.status(500).json({ error: 'Server error' });
  }
}
