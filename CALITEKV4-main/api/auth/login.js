import { adminUsers, redis } from '../db.js'
import bcrypt from 'bcryptjs'
import jwt from 'jsonwebtoken'
import {
  checkRateLimit,
  resetRateLimit,
  checkAccountLock,
  recordFailedLogin,
  resetFailedLoginAttempts,
  validateUsername,
  validatePassword,
  sanitizeString,
  setSecurityHeaders,
  logSecurityEvent,
  getClientIP,
  isSuspiciousIP,
  blacklistIP
} from '../security-utils.js'

export default async function handler(req, res) {
  // Headers de sécurité
  setSecurityHeaders(res)
  
  // CORS Headers (restreint en production)
  const allowedOrigins = process.env.ALLOWED_ORIGINS?.split(',') || ['*']
  const origin = req.headers.origin
  if (allowedOrigins.includes('*') || (origin && allowedOrigins.includes(origin))) {
    res.setHeader('Access-Control-Allow-Origin', origin || '*')
  }
  res.setHeader('Access-Control-Allow-Methods', 'POST, OPTIONS')
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')
  res.setHeader('Access-Control-Allow-Credentials', 'true')

  if (req.method === 'OPTIONS') {
    return res.status(200).end()
  }

  if (req.method !== 'POST') {
    return res.status(405).json({ error: 'Method not allowed' })
  }

  const clientIP = getClientIP(req)

  try {
    // Vérifier que les variables d'environnement sont configurées
    if (!process.env.UPSTASH_REDIS_REST_URL || !process.env.UPSTASH_REDIS_REST_TOKEN) {
      console.error('Variables d\'environnement manquantes:', {
        UPSTASH_REDIS_REST_URL: !!process.env.UPSTASH_REDIS_REST_URL,
        UPSTASH_REDIS_REST_TOKEN: !!process.env.UPSTASH_REDIS_REST_TOKEN,
      });
      await logSecurityEvent('missing_env_vars', { ip: clientIP }, req)
      return res.status(500).json({ 
        error: 'Configuration serveur incomplète',
        message: 'Les variables d\'environnement UPSTASH_REDIS_REST_URL et UPSTASH_REDIS_REST_TOKEN doivent être configurées dans Vercel Dashboard. Voir DEBUG_VERCEL_ENV.md pour plus d\'informations.'
      })
    }

    // Parser le body si nécessaire (Vercel peut ne pas le faire automatiquement)
    let body = req.body
    if (!body || (typeof body === 'string' && body.length > 0)) {
      try {
        if (typeof body === 'string') {
          body = JSON.parse(body)
        }
      } catch (e) {
        // Si le parsing échoue, essayer de lire depuis req
        if (req.body && typeof req.body === 'object') {
          body = req.body
        } else {
          return res.status(400).json({ 
            error: 'Invalid request body format',
            details: 'Body must be valid JSON'
          })
        }
      }
    }

    // Vérifier si l'IP est suspecte
    if (await isSuspiciousIP(clientIP)) {
      await logSecurityEvent('suspicious_ip_access', { ip: clientIP }, req)
      return res.status(403).json({ error: 'Accès refusé' })
    }

    // Valider et nettoyer les entrées
    const rawUsername = body?.username
    const rawPassword = body?.password

    if (!rawUsername || !rawPassword) {
      return res.status(400).json({ 
        error: 'Username and password are required',
        details: {
          hasUsername: !!rawUsername,
          hasPassword: !!rawPassword
        }
      })
    }

    // Récupérer les identifiants UNIQUEMENT depuis les variables d'environnement Vercel
    // IMPORTANT : Ne jamais utiliser de valeurs par défaut en production
    const defaultUsername = process.env.DEFAULT_ADMIN_USERNAME
    const defaultPassword = process.env.DEFAULT_ADMIN_PASSWORD
    
    // Vérifier que les variables d'environnement sont bien configurées
    if (!defaultUsername || !defaultPassword) {
      await logSecurityEvent('missing_admin_env_vars', { hasUsername: !!defaultUsername, hasPassword: !!defaultPassword }, req)
      return res.status(500).json({ 
        error: 'Configuration de sécurité invalide',
        details: 'Les variables d\'environnement DEFAULT_ADMIN_USERNAME et DEFAULT_ADMIN_PASSWORD doivent être configurées dans Vercel'
      })
    }
    
    // Vérifier d'abord s'il existe des utilisateurs
    let hasUsers = false
    try {
      const keys = await redis.keys('admin_user:*')
      hasUsers = keys && keys.length > 0
    } catch (error) {
      // Ignorer l'erreur silencieusement
    }

    // Nettoyer le username
    const username = String(rawUsername || '').trim()
    
    // Vérifier si c'est le compte admin principal (celui configuré dans Vercel)
    // Pour ce compte, on bypass TOUTES les validations car le mot de passe vient des variables Vercel
    const isAdminPrincipal = username === defaultUsername

    // Valider le format du username (sauf pour le compte admin principal)
    if (!isAdminPrincipal) {
      const usernameValidation = validateUsername(username)
      if (!usernameValidation.valid) {
        await logSecurityEvent('invalid_username_format', { username: rawUsername }, req)
        return res.status(400).json({ 
          error: usernameValidation.error,
          field: 'username'
        })
      }
    }

    // Valider le format du password (sauf pour le compte admin principal)
    if (!isAdminPrincipal) {
      const passwordValidation = validatePassword(rawPassword)
      if (!passwordValidation.valid) {
        await logSecurityEvent('invalid_password_format', { username }, req)
        return res.status(400).json({ 
          error: passwordValidation.error,
          field: 'password'
        })
      }
    }

    // DÉSACTIVÉ TEMPORAIREMENT - Pas de rate limiting ni de verrouillage
    // Rate limiting désactivé pour éviter les blocages
    // const ipRateLimit = await checkRateLimit(`ip:${clientIP}`, 10, 15 * 60 * 1000)
    // const accountLock = await checkAccountLock(username)
    // const usernameRateLimit = await checkRateLimit(`username:${username}`, 5, 15 * 60 * 1000)

    // Récupérer l'utilisateur depuis Redis (avec mot de passe)
    let userData = null
    try {
      userData = await adminUsers.getByUsername(username)
    } catch (error) {
      // Erreur lors de la récupération de l'utilisateur - continuer pour créer si nécessaire
      console.error('Erreur lors de la récupération utilisateur:', error)
    }

    // Si l'utilisateur n'existe pas OU si c'est le compte admin principal
    if (!userData || !userData.password) {
      // Si c'est le compte admin principal configuré dans Vercel, le créer/mettre à jour
      if (username === defaultUsername && rawPassword === defaultPassword) {
        try {
          // Créer le compte admin avec bcrypt
          const hashedPassword = await bcrypt.hash(defaultPassword, 10)
          const newUser = await adminUsers.create({
            id: `admin_${Date.now()}`,
            username: defaultUsername,
            password: hashedPassword,
            role: 'admin'
          })
          
          // Réessayer de récupérer l'utilisateur avec le mot de passe
          userData = await adminUsers.getByUsername(defaultUsername)
          
          // Si toujours pas d'utilisateur, essayer de le créer directement dans Redis
          if (!userData || !userData.password) {
            // Créer directement dans Redis
            const userKey = `admin_user:${newUser.id}`
            const userDataToStore = {
              id: newUser.id,
              username: defaultUsername,
              password: hashedPassword,
              role: 'admin',
              createdAt: new Date().toISOString(),
              updatedAt: new Date().toISOString()
            }
            await redis.set(userKey, JSON.stringify(userDataToStore))
            userData = userDataToStore
          }
        } catch (error) {
          console.error('Erreur lors de la création du compte admin:', error)
          return res.status(500).json({ 
            error: 'Erreur lors de la création du compte',
            details: process.env.NODE_ENV === 'development' ? error.message : undefined
          })
        }
      } else {
        // Pas les bons identifiants et pas d'utilisateur existant
        await logSecurityEvent('failed_login_no_user', { username }, req)
        await new Promise(resolve => setTimeout(resolve, 100 + Math.random() * 100))
        return res.status(401).json({ error: 'Invalid credentials' })
      }
    }

    // Vérifier le mot de passe
    let isValid = false
    
    // PROTECTION : Pour le compte admin principal, vérifier le mot de passe depuis les variables d'environnement
    if (username === defaultUsername) {
      // Le compte admin principal doit utiliser le mot de passe depuis DEFAULT_ADMIN_PASSWORD
      isValid = rawPassword === defaultPassword
      
      // Si le mot de passe correspond, mettre à jour le hash dans Redis pour qu'il corresponde
      if (isValid) {
        const hashedPassword = await bcrypt.hash(defaultPassword, 10)
        // Mettre à jour le mot de passe dans Redis pour qu'il corresponde toujours
        const userKey = `admin_user:${userData.id}`
        const updatedUserData = {
          ...userData,
          password: hashedPassword
        }
        await redis.set(userKey, JSON.stringify(updatedUserData))
      }
    } else {
      // Pour les autres comptes, vérifier avec bcrypt
      try {
        isValid = await bcrypt.compare(rawPassword, userData.password)
      } catch (error) {
        // Erreur lors de la comparaison du mot de passe
        await logSecurityEvent('password_verification_error', { username }, req)
        await recordFailedLogin(username)
        return res.status(401).json({ error: 'Invalid credentials' })
      }
    }
    
    if (!isValid) {
      // Pas d'enregistrement des tentatives échouées - système désactivé
      await logSecurityEvent('failed_login', { username, ip: clientIP }, req)
      
      return res.status(401).json({ error: 'Invalid credentials' })
    }

    // Connexion réussie - pas besoin de réinitialiser les compteurs (système désactivé)
    // await resetFailedLoginAttempts(username)
    // await resetRateLimit(`username:${username}`)
    // await resetRateLimit(`ip:${clientIP}`)

    // Générer un token JWT avec un secret fort
    const JWT_SECRET = process.env.JWT_SECRET
    if (!JWT_SECRET || JWT_SECRET === 'changez-moi-en-production') {
      await logSecurityEvent('weak_jwt_secret', { username }, req)
      return res.status(500).json({ error: 'Configuration de sécurité invalide' })
    }

    // Token avec expiration plus courte et refresh token
    // Inclure l'IP pour protection contre vol de token
    const token = jwt.sign(
      { 
        userId: userData.id, 
        username: userData.username,
        role: userData.role || 'admin',
        ip: clientIP, // Ajouter l'IP pour vérification ultérieure
        iat: Math.floor(Date.now() / 1000)
      },
      JWT_SECRET,
      { 
        expiresIn: '2h', // Expiration réduite à 2h
        algorithm: 'HS256' // Forcer l'algorithme HS256
      }
    )

    // Générer un refresh token séparé
    const refreshToken = jwt.sign(
      { 
        userId: userData.id, 
        type: 'refresh',
        ip: clientIP // Ajouter l'IP aussi pour le refresh token
      },
      JWT_SECRET,
      { 
        expiresIn: '7d',
        algorithm: 'HS256' // Forcer l'algorithme HS256
      }
    )

    // Enregistrer le refresh token dans Redis
    await redis.setex(`refresh_token:${userData.id}`, 7 * 24 * 60 * 60, refreshToken)

    await logSecurityEvent('successful_login', { username, ip: clientIP }, req)

    // Retourner le token dans un cookie httpOnly pour plus de sécurité
    res.setHeader('Set-Cookie', [
      `adminToken=${token}; HttpOnly; Secure; SameSite=Strict; Path=/; Max-Age=7200`,
      `refreshToken=${refreshToken}; HttpOnly; Secure; SameSite=Strict; Path=/; Max-Age=604800`
    ])

    return res.json({
      success: true,
      token, // Garder aussi dans le body pour compatibilité
      refreshToken, // Pour le refresh
      user: {
        id: userData.id,
        username: userData.username,
        role: userData.role || 'admin'
      }
    })
  } catch (error) {
    // Ne pas exposer les détails de l'erreur pour la sécurité
    await logSecurityEvent('login_error', { error: error.message, ip: clientIP }, req)
    return res.status(500).json({ error: 'Erreur de connexion' })
  }
}
