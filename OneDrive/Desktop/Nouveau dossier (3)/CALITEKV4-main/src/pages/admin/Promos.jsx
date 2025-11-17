import React, { useState, useEffect } from 'react'
import { motion, AnimatePresence } from 'framer-motion'

const AdminPromos = () => {
  const [promos, setPromos] = useState([])
  const [loading, setLoading] = useState(true)
  const [showModal, setShowModal] = useState(false)
  const [editingPromo, setEditingPromo] = useState(null)

  useEffect(() => {
    fetchPromos()
  }, [])

  const fetchPromos = async () => {
    try {
      const response = await fetch('/api/promos', {
        headers: {
          'Authorization': `Bearer ${localStorage.getItem('adminToken')}`
        }
      })
      if (response.ok) {
        const data = await response.json()
        setPromos(Array.isArray(data) ? data : [])
      }
    } catch (error) {
      console.error('Erreur chargement promos:', error)
      setPromos([])
    } finally {
      setLoading(false)
    }
  }

  const handleDelete = async (id) => {
    if (!confirm('Supprimer ce code promo ?')) return

    try {
      const response = await fetch(`/api/promos/${id}`, {
        method: 'DELETE',
        headers: {
          'Authorization': `Bearer ${localStorage.getItem('adminToken')}`
        }
      })
      if (response.ok) {
        fetchPromos()
      }
    } catch (error) {
      console.error('Erreur suppression promo:', error)
    }
  }

  if (loading) {
    return (
      <div className="flex items-center justify-center h-64">
        <div className="animate-spin rounded-full h-16 w-16 border-t-2 border-b-2 border-white"></div>
      </div>
    )
  }

  return (
    <div className="min-h-screen bg-black">
    <div>
      <div className="flex items-center justify-between mb-8">
        <div>
          <h1 className="text-3xl lg:text-4xl font-bold text-white mb-2">
            Codes Promo
          </h1>
          <p className="text-white">{promos.length} code(s) promo</p>
        </div>
        <button
          onClick={() => {
            setEditingPromo(null)
            setShowModal(true)
          }}
          className="px-6 py-3 bg-gradient-to-r from-purple-600 to-pink-600 rounded-lg text-white font-semibold hover:from-purple-700 hover:to-pink-700 transition-all"
        >
          ➕ Ajouter un code
        </button>
      </div>

      <div className="neon-border rounded-2xl overflow-hidden bg-slate-900/50 backdrop-blur-sm">
        {promos.length === 0 ? (
          <div className="text-center py-20">
            <p className="text-white text-xl mb-4">Aucun code promo</p>
            <button
              onClick={() => setShowModal(true)}
              className="px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 font-bold"
            >
              Créer mon premier code
            </button>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead className="bg-slate-800/50">
                <tr>
                  <th className="px-6 py-4 text-left text-sm font-semibold text-white">Code</th>
                  <th className="px-6 py-4 text-left text-sm font-semibold text-white">Réduction</th>
                  <th className="px-6 py-4 text-left text-sm font-semibold text-white">Statut</th>
                  <th className="px-6 py-4 text-right text-sm font-semibold text-white">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-800">
                {promos.map((promo) => (
                  <motion.tr
                    key={promo.id}
                    initial={{ opacity: 0 }}
                    animate={{ opacity: 1 }}
                    className="hover:bg-slate-800/30"
                  >
                    <td className="px-6 py-4">
                      <span className="text-white font-bold text-lg">{promo.code}</span>
                    </td>
                    <td className="px-6 py-4">
                      <div>
                        <span className="text-green-400 font-bold">-{promo.discount}€</span>
                        {promo.minAmount > 0 && (
                          <p className="text-white text-xs mt-1">Min: {promo.minAmount}€</p>
                        )}
                      </div>
                    </td>
                    <td className="px-6 py-4">
                      <span className={`px-3 py-1 rounded-full text-sm ${
                        promo.enabled 
                          ? 'bg-green-500/20 text-green-400' 
                          : 'bg-gray-500/20 text-white'
                      }`}>
                        {promo.enabled ? '✅ Actif' : '❌ Inactif'}
                      </span>
                    </td>
                    <td className="px-6 py-4">
                      <div className="flex items-center justify-end space-x-2">
                        <button
                          onClick={() => {
                            setEditingPromo(promo)
                            setShowModal(true)
                          }}
                          className="px-3 py-2 bg-gray-700/20 border border-gray-600/50 rounded-lg text-white hover:bg-gray-600/30"
                        >
                          ✏️
                        </button>
                        <button
                          onClick={() => handleDelete(promo.id)}
                          className="px-3 py-2 bg-gray-800/20 border border-gray-600/50 rounded-lg text-white hover:bg-gray-700/30"
                        >
                          🗑️
                        </button>
                      </div>
                    </td>
                  </motion.tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <AnimatePresence>
        {showModal && (
          <PromoModal
            promo={editingPromo}
            onClose={() => setShowModal(false)}
            onSuccess={() => {
              setShowModal(false)
              fetchPromos()
            }}
          />
        )}
      </AnimatePresence>
      </div>
    </div>
  )
}

const PromoModal = ({ promo, onClose, onSuccess }) => {
  const [formData, setFormData] = useState({
    code: promo?.code || '',
    discount: promo?.discount || '',
    minAmount: promo?.minAmount || '',
    enabled: promo?.enabled !== false
  })
  const [loading, setLoading] = useState(false)

  const handleSubmit = async (e) => {
    e.preventDefault()
    setLoading(true)

    try {
      const url = promo ? `/api/promos/${promo.id}` : '/api/promos'
      const method = promo ? 'PUT' : 'POST'

      const response = await fetch(url, {
        method,
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${localStorage.getItem('adminToken')}`
        },
        body: JSON.stringify(formData)
      })

      if (response.ok) {
        alert('✅ Code promo sauvegardé !')
        onSuccess()
      } else {
        const error = await response.json()
        alert('❌ Erreur : ' + (error.error || 'Erreur inconnue'))
      }
    } catch (error) {
      console.error('Erreur sauvegarde promo:', error)
      alert('❌ Erreur lors de la sauvegarde')
    } finally {
      setLoading(false)
    }
  }

  return (
    <motion.div
      initial={{ opacity: 0 }}
      animate={{ opacity: 1 }}
      exit={{ opacity: 0 }}
      className="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4"
      onClick={onClose}
    >
      <motion.div
        initial={{ scale: 0.95, opacity: 0 }}
        animate={{ scale: 1, opacity: 1 }}
        exit={{ scale: 0.95, opacity: 0 }}
        className="neon-border rounded-2xl p-6 bg-slate-900 w-full max-w-md"
        onClick={(e) => e.stopPropagation()}
      >
        <h2 className="text-2xl font-bold text-white mb-6">
          {promo ? 'Modifier le code' : 'Nouveau code promo'}
        </h2>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-white mb-2">Code</label>
            <input
              type="text"
              value={formData.code}
              onChange={(e) => setFormData({ ...formData, code: e.target.value.toUpperCase() })}
              placeholder="BIENVENUE10"
              required
              className="w-full px-4 py-3 bg-slate-800 border border-gray-700/30 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-white uppercase"
            />
          </div>

          <div>
            <label className="block text-white mb-2">Réduction (€)</label>
            <input
              type="number"
              min="0"
              step="0.01"
              value={formData.discount}
              onChange={(e) => setFormData({ ...formData, discount: e.target.value })}
              placeholder="5.00"
              required
              className="w-full px-4 py-3 bg-slate-800 border border-gray-700/30 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-white"
            />
          </div>

          <div>
            <label className="block text-white mb-2">Montant minimum (€)</label>
            <input
              type="number"
              min="0"
              step="0.01"
              value={formData.minAmount}
              onChange={(e) => setFormData({ ...formData, minAmount: e.target.value })}
              placeholder="0 (pas de minimum)"
              className="w-full px-4 py-3 bg-slate-800 border border-gray-700/30 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-white"
            />
            <p className="text-white text-xs mt-1">Le panier doit atteindre ce montant pour utiliser le code</p>
          </div>

          <label className="flex items-center space-x-3 cursor-pointer">
            <input
              type="checkbox"
              checked={formData.enabled}
              onChange={(e) => setFormData({ ...formData, enabled: e.target.checked })}
              className="w-5 h-5"
            />
            <span className="text-white">Code actif</span>
          </label>

          <div className="flex gap-3 mt-6">
            <button
              type="submit"
              disabled={loading}
              className="flex-1 py-3 bg-purple-600 text-white rounded-lg font-bold hover:bg-purple-700 transition-colors disabled:opacity-50"
            >
              {loading ? 'Enregistrement...' : 'Enregistrer'}
            </button>
            <button
              type="button"
              onClick={onClose}
              className="flex-1 py-3 bg-gray-700 text-white rounded-lg font-bold hover:bg-gray-600 transition-colors"
            >
              Annuler
            </button>
          </div>
        </form>
      </motion.div>
    </motion.div>
  )
}

export default AdminPromos
