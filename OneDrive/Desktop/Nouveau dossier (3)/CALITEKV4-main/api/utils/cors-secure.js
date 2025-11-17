/**
 * Fonction CORS sécurisée centralisée
 * Remplace tous les CORS ouverts (*) par des origines autorisées
 */

/**
 * Vérifie si une origine est autorisée
 */
function isOriginAllowed(origin) {
  if (!origin) return false
  
  // Domaines Telegram autorisés
  const telegramDomains = [
    'web.telegram.org',
    'telegram.org',
    't.me',
    'telegram.me'
  ]
  
  // Vérifier les domaines Telegram
  const isTelegram = telegramDomains.some(domain => origin.includes(domain))
  
  // Vérifier les domaines Vercel
  const isVercel = origin.includes('vercel.app')
  
  // En développement, autoriser localhost
  const isLocalhost = process.env.NODE_ENV !== 'production' && 
    (origin.includes('localhost') || origin.includes('127.0.0.1'))
  
  // Vérifier les origines personnalisées depuis les variables d'environnement
  const allowedOrigins = process.env.ALLOWED_ORIGINS?.split(',').map(o => o.trim()) || []
  const isCustom = allowedOrigins.some(allowed => origin === allowed || origin.includes(allowed))
  
  return isTelegram || isVercel || isLocalhost || isCustom
}

/**
 * Applique les headers CORS sécurisés
 * @param {Object} req - Requête HTTP
 * @param {Object} res - Réponse HTTP
 * @returns {boolean} - True si l'origine est autorisée
 */
export function applySecureCORS(req, res) {
  const origin = req.headers.origin || ''
  
  if (isOriginAllowed(origin)) {
    res.setHeader('Access-Control-Allow-Origin', origin)
    res.setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS, PATCH')
    res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Telegram-Bot-Api-Secret-Token')
    res.setHeader('Access-Control-Allow-Credentials', 'true')
    res.setHeader('Access-Control-Max-Age', '86400')
    return true
  }
  
  // En production, bloquer les origines non autorisées
  if (process.env.NODE_ENV === 'production') {
    return false
  }
  
  // En développement, autoriser localhost même si l'origine n'est pas définie
  if (origin.includes('localhost') || origin.includes('127.0.0.1')) {
    res.setHeader('Access-Control-Allow-Origin', origin)
    res.setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS, PATCH')
    res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')
    res.setHeader('Access-Control-Allow-Credentials', 'true')
    return true
  }
  
  return false
}

/**
 * Retourne les headers CORS pour les requêtes OPTIONS
 */
export function getCORSHeaders(req) {
  const origin = req.headers.origin || ''
  
  if (isOriginAllowed(origin)) {
    return {
      'Access-Control-Allow-Origin': origin,
      'Access-Control-Allow-Methods': 'GET, POST, PUT, DELETE, OPTIONS, PATCH',
      'Access-Control-Allow-Headers': 'Content-Type, Authorization, X-Telegram-Bot-Api-Secret-Token',
      'Access-Control-Allow-Credentials': 'true',
      'Access-Control-Max-Age': '86400'
    }
  }
  
  // En développement, autoriser localhost
  if (process.env.NODE_ENV !== 'production' && (origin.includes('localhost') || origin.includes('127.0.0.1'))) {
    return {
      'Access-Control-Allow-Origin': origin,
      'Access-Control-Allow-Methods': 'GET, POST, PUT, DELETE, OPTIONS, PATCH',
      'Access-Control-Allow-Headers': 'Content-Type, Authorization',
      'Access-Control-Allow-Credentials': 'true'
    }
  }
  
  // Par défaut, ne pas autoriser
  return {
    'Access-Control-Allow-Origin': 'null'
  }
}

