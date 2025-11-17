/**
 * Protection des réponses API contre l'inspection et le cache
 * Empêche l'affichage du contenu dans DevTools/Network
 */

/**
 * Ajoute les headers pour empêcher la mise en cache
 */
export function setNoCacheHeaders(res) {
  res.setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private, max-age=0')
  res.setHeader('Pragma', 'no-cache')
  res.setHeader('Expires', '0')
  res.setHeader('X-Content-Type-Options', 'nosniff')
  res.setHeader('X-Frame-Options', 'DENY')
  res.setHeader('X-XSS-Protection', '1; mode=block')
}

/**
 * Chiffre les données sensibles avant envoi
 * Utilise un chiffrement simple basé sur une clé secrète
 */
export function encryptSensitiveData(data, secretKey = null) {
  if (!secretKey) {
    secretKey = process.env.ENCRYPTION_KEY || process.env.JWT_SECRET || 'default-key'
  }

  try {
    const crypto = require('crypto')
    const algorithm = 'aes-256-cbc'
    const key = crypto.scryptSync(secretKey, 'salt', 32)
    const iv = crypto.randomBytes(16)
    
    const cipher = crypto.createCipheriv(algorithm, key, iv)
    let encrypted = cipher.update(JSON.stringify(data), 'utf8', 'hex')
    encrypted += cipher.final('hex')
    
    return {
      encrypted: encrypted,
      iv: iv.toString('hex')
    }
  } catch (error) {
    console.error('Erreur chiffrement:', error)
    return data // Retourner les données non chiffrées en cas d'erreur
  }
}

/**
 * Obfusque les données pour rendre l'inspection plus difficile
 */
export function obfuscateResponse(data) {
  if (typeof data !== 'object' || data === null) {
    return data
  }

  // Créer une copie pour ne pas modifier l'original
  const obfuscated = Array.isArray(data) ? [...data] : { ...data }

  // Obfusquer les champs sensibles
  const sensitiveFields = ['password', 'token', 'secret', 'key', 'email', 'phone']
  
  function obfuscateObject(obj) {
    if (Array.isArray(obj)) {
      return obj.map(item => 
        typeof item === 'object' && item !== null ? obfuscateObject(item) : item
      )
    }
    
    const result = {}
    for (const [key, value] of Object.entries(obj)) {
      const lowerKey = key.toLowerCase()
      if (sensitiveFields.some(field => lowerKey.includes(field))) {
        // Remplacer par des astérisques
        result[key] = typeof value === 'string' 
          ? '*'.repeat(Math.min(value.length, 20))
          : '***'
      } else if (typeof value === 'object' && value !== null) {
        result[key] = obfuscateObject(value)
      } else {
        result[key] = value
      }
    }
    return result
  }

  return obfuscateObject(obfuscated)
}

/**
 * Ajoute des headers pour empêcher l'inspection dans DevTools
 */
export function setAntiInspectionHeaders(res) {
  // Empêcher la mise en cache
  setNoCacheHeaders(res)
  
  // Headers supplémentaires pour décourager l'inspection
  res.setHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet')
  res.setHeader('X-Download-Options', 'noopen')
  res.setHeader('X-Permitted-Cross-Domain-Policies', 'none')
  
  // Empêcher l'embedding
  res.setHeader('Content-Security-Policy', 
    "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; " +
    "style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; " +
    "font-src 'self' data: https://fonts.gstatic.com; " +
    "connect-src 'self' https:; frame-ancestors 'none'; " +
    "base-uri 'self'; form-action 'self';"
  )
}

/**
 * Wrapper pour protéger une réponse API
 */
export function protectAPIResponse(res, data, options = {}) {
  const {
    obfuscate = false,
    encrypt = false,
    noCache = true,
    antiInspection = true
  } = options

  // Headers de protection
  if (noCache) {
    setNoCacheHeaders(res)
  }
  
  if (antiInspection) {
    setAntiInspectionHeaders(res)
  }

  // Traiter les données
  let responseData = data
  
  if (obfuscate) {
    responseData = obfuscateResponse(data)
  }
  
  if (encrypt) {
    responseData = encryptSensitiveData(data)
  }

  return responseData
}

/**
 * Détecte si la requête vient de DevTools
 */
export function isDevToolsInspection(req) {
  const userAgent = req.headers['user-agent'] || ''
  const referer = req.headers.referer || ''
  
  // Signes de DevTools
  const devToolsIndicators = [
    /DevTools/i,
    /chrome-devtools/i,
    /firefox-devtools/i,
    /safari-devtools/i
  ]
  
  // Vérifier les headers spécifiques à DevTools
  const hasDevToolsHeaders = 
    req.headers['sec-fetch-site'] === 'none' ||
    req.headers['sec-fetch-mode'] === 'navigate' ||
    (req.headers['sec-ch-ua'] && !req.headers['sec-ch-ua-platform']?.includes('Mobile'))
  
  // Vérifier si c'est une requête depuis un navigateur desktop
  const isDesktop = /Windows|Macintosh|Linux/i.test(userAgent) && 
                   !/Mobile|Android|iPhone|iPad/i.test(userAgent)
  
  return devToolsIndicators.some(pattern => pattern.test(userAgent)) ||
         (hasDevToolsHeaders && isDesktop) ||
         referer.includes('chrome-devtools://') ||
         referer.includes('devtools://')
}

/**
 * Réponse sécurisée avec protection contre l'inspection
 */
export function sendSecureResponse(res, data, statusCode = 200, options = {}) {
  const {
    obfuscate = true, // Par défaut, obfusquer
    encrypt = false,
    noCache = true,
    antiInspection = true,
    contentType = 'application/json'
  } = options

  // Protéger la réponse
  const protectedData = protectAPIResponse(res, data, {
    obfuscate,
    encrypt,
    noCache,
    antiInspection
  })

  // Headers de réponse
  res.setHeader('Content-Type', contentType)
  
  // Ajouter un header personnalisé pour indiquer que c'est une réponse sécurisée
  res.setHeader('X-Response-Protected', 'true')
  res.setHeader('X-Response-Type', encrypt ? 'encrypted' : obfuscate ? 'obfuscated' : 'normal')

  // Envoyer la réponse
  res.status(statusCode).json(protectedData)
}

