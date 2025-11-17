/**
 * Middleware de sécurité pour webapp Telegram
 * Bloque les accès depuis PC/DevTools et autorise uniquement mobile/Telegram
 */

import { logSecurityEvent, getClientIP } from '../security-utils.js'

// Domaines Telegram autorisés
const TELEGRAM_DOMAINS = [
  'web.telegram.org',
  'telegram.org',
  't.me',
  'telegram.me'
]

// User-Agents mobiles autorisés
const MOBILE_USER_AGENTS = [
  /Mobile/i,
  /Android/i,
  /iPhone/i,
  /iPad/i,
  /iPod/i,
  /BlackBerry/i,
  /Windows Phone/i,
  /Telegram/i
]

// User-Agents bloqués (PC/DevTools)
const BLOCKED_USER_AGENTS = [
  /Chrome.*Windows/i,
  /Firefox.*Windows/i,
  /Safari.*Macintosh/i,
  /Edge.*Windows/i,
  /Opera.*Windows/i,
  /Chrome.*Linux/i,
  /Firefox.*Linux/i
]

/**
 * Vérifie si la requête vient d'un appareil mobile
 */
export function isMobileDevice(req) {
  const userAgent = req.headers['user-agent'] || ''
  
  // Vérifier si c'est un user-agent mobile
  const isMobileUA = MOBILE_USER_AGENTS.some(pattern => pattern.test(userAgent))
  
  // Vérifier si c'est un user-agent PC (à bloquer)
  const isPC = BLOCKED_USER_AGENTS.some(pattern => pattern.test(userAgent))
  
  // Si c'est clairement un PC, bloquer
  if (isPC && !isMobileUA) {
    return false
  }
  
  return isMobileUA
}

/**
 * Vérifie si la requête vient de Telegram
 */
export function isTelegramRequest(req) {
  const origin = req.headers.origin || ''
  const referer = req.headers.referer || ''
  const userAgent = req.headers['user-agent'] || ''
  
  // Vérifier l'origine/referer Telegram
  const isTelegramOrigin = TELEGRAM_DOMAINS.some(domain => 
    origin.includes(domain) || referer.includes(domain)
  )
  
  // Vérifier le user-agent Telegram
  const isTelegramUA = /Telegram/i.test(userAgent)
  
  // Vérifier le header spécifique Telegram Web App
  const hasTelegramHeader = req.headers['x-telegram-bot-api-secret-token'] !== undefined
  
  return isTelegramOrigin || isTelegramUA || hasTelegramHeader
}

/**
 * Détecte si la requête vient de DevTools
 */
export function isDevToolsRequest(req) {
  const userAgent = req.headers['user-agent'] || ''
  
  // Détecter les signes de DevTools
  const devToolsIndicators = [
    /Chrome.*DevTools/i,
    /Firefox.*DevTools/i,
    /Safari.*WebKit.*DevTools/i,
    /Edge.*DevTools/i
  ]
  
  // Vérifier si DevTools est ouvert (via headers spécifiques)
  const hasDevToolsHeaders = 
    req.headers['sec-ch-ua'] !== undefined ||
    req.headers['sec-fetch-site'] === 'none' ||
    req.headers['sec-fetch-mode'] === 'navigate'
  
  // Vérifier si c'est une requête depuis un navigateur desktop
  const isDesktopBrowser = /Windows|Macintosh|Linux/i.test(userAgent) && 
                          !/Mobile|Android|iPhone|iPad/i.test(userAgent)
  
  return devToolsIndicators.some(pattern => pattern.test(userAgent)) || 
         (hasDevToolsHeaders && isDesktopBrowser)
}

/**
 * Vérifie si la requête est autorisée (mobile/Telegram uniquement)
 */
export async function verifyMobileTelegramAccess(req) {
  const clientIP = getClientIP(req)
  const userAgent = req.headers['user-agent'] || 'unknown'
  const origin = req.headers.origin || ''
  
  // 1. Vérifier si c'est une requête Telegram
  if (isTelegramRequest(req)) {
    return { 
      allowed: true, 
      reason: 'telegram_request',
      device: 'telegram'
    }
  }
  
  // 2. Vérifier si c'est un appareil mobile
  if (isMobileDevice(req)) {
    // Vérifier que ce n'est pas DevTools
    if (isDevToolsRequest(req)) {
      await logSecurityEvent('devtools_access_attempt', {
        ip: clientIP,
        userAgent,
        origin
      }, req)
      return { 
        allowed: false, 
        reason: 'devtools_detected',
        device: 'mobile_devtools'
      }
    }
    
    return { 
      allowed: true, 
      reason: 'mobile_device',
      device: 'mobile'
    }
  }
  
  // 3. Bloquer les requêtes PC/Desktop
  await logSecurityEvent('desktop_access_blocked', {
    ip: clientIP,
    userAgent,
    origin
  }, req)
  
  return { 
    allowed: false, 
    reason: 'desktop_not_allowed',
    device: 'desktop'
  }
}

/**
 * Middleware pour protéger les routes API (mobile/Telegram uniquement)
 */
export function requireMobileTelegram(handler) {
  return async (req, res) => {
    // Vérifier l'accès mobile/Telegram
    const accessCheck = await verifyMobileTelegramAccess(req)
    
    if (!accessCheck.allowed) {
      await logSecurityEvent('unauthorized_device_access', {
        reason: accessCheck.reason,
        device: accessCheck.device,
        ip: getClientIP(req),
        userAgent: req.headers['user-agent']
      }, req)
      
      return res.status(403).json({
        error: 'Forbidden',
        message: 'Accès réservé aux applications mobiles et Telegram uniquement',
        reason: accessCheck.reason
      })
    }
    
    // Ajouter les infos de device à la requête
    req.deviceInfo = {
      type: accessCheck.device,
      isTelegram: accessCheck.device === 'telegram',
      isMobile: accessCheck.device === 'mobile'
    }
    
    // Appeler le handler original
    return handler(req, res)
  }
}

/**
 * Vérifie et restreint CORS aux domaines autorisés
 */
export function setTelegramCORS(req, res) {
  const origin = req.headers.origin || ''
  
  // Domaines autorisés : Telegram + votre domaine Vercel
  const allowedOrigins = [
    ...TELEGRAM_DOMAINS.map(d => `https://${d}`),
    process.env.ALLOWED_ORIGINS?.split(',') || []
  ].flat().filter(Boolean)
  
  // Vérifier si l'origine est autorisée
  const isAllowed = allowedOrigins.some(allowed => 
    origin.includes(allowed) || origin === allowed
  ) || origin.includes('vercel.app') // Autoriser votre domaine Vercel
  
  if (isAllowed) {
    res.setHeader('Access-Control-Allow-Origin', origin)
  } else {
    // En production, bloquer les origines non autorisées
    if (process.env.NODE_ENV === 'production') {
      return false
    }
    // En développement, autoriser localhost
    if (origin.includes('localhost') || origin.includes('127.0.0.1')) {
      res.setHeader('Access-Control-Allow-Origin', origin)
    } else {
      return false
    }
  }
  
  res.setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Telegram-Bot-Api-Secret-Token')
  res.setHeader('Access-Control-Allow-Credentials', 'true')
  
  return true
}

