import { Redis } from '@upstash/redis'
import { verifyAuth } from '../auth-utils.js'

const redis = Redis.fromEnv()

export default async function handler(req, res) {
  res.setHeader('Access-Control-Allow-Origin', '*')
  res.setHeader('Access-Control-Allow-Methods', 'GET, PUT, DELETE, OPTIONS')
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')

  if (req.method === 'OPTIONS') {
    return res.status(200).end()
  }

  try {
    const { id } = req.query
    const user = await verifyAuth(req)
    if (!user || user.role !== 'admin') {
      return res.status(403).json({ error: 'Accès admin requis' })
    }

    if (req.method === 'GET') {
      const promo = await redis.get(`promo:${id}`)
      if (!promo) {
        return res.status(404).json({ error: 'Promo not found' })
      }
      return res.json(promo)
    }

    if (req.method === 'PUT') {
      const promo = await redis.get(`promo:${id}`)
      if (!promo) {
        return res.status(404).json({ error: 'Promo not found' })
      }

      const updated = {
        ...promo,
        ...req.body,
        id,
        updatedAt: new Date().toISOString()
      }

      await redis.set(`promo:${id}`, updated)
      return res.json(updated)
    }

    if (req.method === 'DELETE') {
      await redis.del(`promo:${id}`)
      return res.json({ success: true })
    }

    return res.status(405).json({ error: 'Method not allowed' })
  } catch (error) {
    if (error.message === 'Admin access required') {
      return res.status(403).json({ error: 'Accès admin requis' })
    }
    return res.status(500).json({ error: 'Internal server error' })
  }
}
