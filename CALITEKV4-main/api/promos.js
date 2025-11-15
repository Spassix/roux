import { Redis } from '@upstash/redis'
import { verifyAuth } from './auth-utils.js'

const redis = Redis.fromEnv()

export default async function handler(req, res) {
  res.setHeader('Access-Control-Allow-Origin', '*')
  res.setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')

  if (req.method === 'OPTIONS') {
    return res.status(200).end()
  }

  try {
    // GET - Public (retourne seulement les actifs) ou Admin (retourne tout)
    if (req.method === 'GET') {
      let isAdmin = false
      try {
        const user = await verifyAuth(req)
        isAdmin = user && user.role === 'admin'
      } catch (e) {
        // Non authentifié = accès public
      }

      const keys = await redis.keys('promo:*')
      const promos = []

      for (const key of keys) {
        const promo = await redis.get(key)
        if (promo) {
          // Si admin, retourner tous les promos
          // Si public, retourner seulement les actifs
          if (isAdmin || promo.enabled) {
            promos.push(promo)
          }
        }
      }

      return res.json(promos)
    }

    // POST - Admin uniquement
    if (req.method === 'POST') {
      const user = await verifyAuth(req)
      if (!user || user.role !== 'admin') {
        return res.status(403).json({ error: 'Accès admin requis' })
      }

      const { code, discount, minAmount, enabled } = req.body

      if (!code || !discount) {
        return res.status(400).json({ error: 'Code et discount requis' })
      }

      const promoId = `promo_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`
      const promo = {
        id: promoId,
        code: code.toUpperCase(),
        discount: Number(discount),
        minAmount: Number(minAmount) || 0,
        enabled: enabled !== false,
        createdAt: new Date().toISOString()
      }

      await redis.set(`promo:${promoId}`, promo)
      return res.json(promo)
    }

    return res.status(405).json({ error: 'Method not allowed' })
  } catch (error) {
    console.error('Promos API error:', error)
    if (error.message === 'Admin access required') {
      return res.status(403).json({ error: 'Accès admin requis' })
    }
    // En développement, retourner le message d'erreur complet pour le debugging
    const isDevelopment = process.env.NODE_ENV !== 'production'
    return res.status(500).json({ 
      error: 'Internal server error',
      message: isDevelopment ? error.message : undefined,
      stack: isDevelopment ? error.stack : undefined
    })
  }
}

export const config = {
  api: {
    bodyParser: false,
  },
}
