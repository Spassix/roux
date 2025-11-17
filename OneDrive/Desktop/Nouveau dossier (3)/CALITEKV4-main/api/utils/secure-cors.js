/**
 * Utilitaire CORS sécurisé pour webapp Telegram
 * Restreint les origines aux domaines autorisés uniquement
 */

import { setTelegramCORS } from '../security/mobile-telegram-guard.js'

/**
 * Applique les headers CORS sécurisés
 * @param {Object} req - Requête HTTP
 * @param {Object} res - Réponse HTTP
 * @returns {boolean} - True si l'origine est autorisée
 */
export function applySecureCORS(req, res) {
  return setTelegramCORS(req, res)
}

/**
 * Headers CORS pour les requêtes OPTIONS
 */
export function getCORSHeaders(req) {
  const origin = req.headers.origin || ''
  
  // Domaines autorisés
  const allowedOrigins = [
    'web.telegram.org',
    'telegram.org',
    't.me',
    'telegram.me'
  ]
  
  const isAllowed = allowedOrigins.some(domain => 
    origin.includes(domain)
  ) || origin.includes('vercel.app') || 
     (process.env.NODE_ENV !== 'production' && origin.includes('localhost'))
  
  if (isAllowed) {
    return {
      'Access-Control-Allow-Origin': origin,
      'Access-Control-Allow-Methods': 'GET, POST, PUT, DELETE, OPTIONS',
      'Access-Control-Allow-Headers': 'Content-Type, Authorization, X-Telegram-Bot-Api-Secret-Token',
      'Access-Control-Allow-Credentials': 'true'
    }
  }
  
  // En production, bloquer les origines non autorisées
  if (process.env.NODE_ENV === 'production') {
    return {
      'Access-Control-Allow-Origin': 'null'
    }
  }
  
  // En développement, autoriser localhost
  return {
    'Access-Control-Allow-Origin': origin.includes('localhost') ? origin : 'null',
    'Access-Control-Allow-Methods': 'GET, POST, PUT, DELETE, OPTIONS',
    'Access-Control-Allow-Headers': 'Content-Type, Authorization',
    'Access-Control-Allow-Credentials': 'true'
  }
}

