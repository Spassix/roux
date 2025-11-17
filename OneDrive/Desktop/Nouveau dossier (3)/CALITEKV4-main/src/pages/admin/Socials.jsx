import React, { useState, useEffect } from 'react'
import { error as logError } from '../../utils/logger'
import { motion, AnimatePresence } from 'framer-motion'
import { getAll, save, deleteById } from '../../utils/api'

const SocialModal = ({ social, onClose, onSuccess }) => {
  const [formData, setFormData] = useState({
    name: social?.name || '',
    icon: social?.icon || '🌐',
    description: social?.description || '',
    url: social?.url || ''
  })
  const [loading, setLoading] = useState(false)

  // Mettre à jour le formData quand social change
  useEffect(() => {
    setFormData({
      name: social?.name || '',
      icon: social?.icon || '🌐',
      description: social?.description || '',
      url: social?.url || ''
    })
  }, [social])

  const handleSubmit = async (e) => {
    e.preventDefault()
    
    // Validation
    if (!formData.name || !formData.name.trim()) {
      alert('Le nom du réseau social est requis')
      return
    }
    
    setLoading(true)

    try {
      const socialData = {
        name: formData.name.trim(),
        icon: formData.icon || '🌐',
        description: formData.description || '',
        url: formData.url || '',
        updatedAt: new Date().toISOString()
      }

      // Si c'est une modification, inclure l'ID existant
      if (social?.id) {
        socialData.id = social.id
      } else {
        // Pour une nouvelle entité, ne pas générer l'ID - le serveur le fera
        socialData.createdAt = new Date().toISOString()
      }

      console.log('Saving social:', socialData)
      const result = await save('socials', socialData)
      console.log('Save result:', result)
      
      if (result && result.error) {
        throw new Error(result.error)
      }
      
      onSuccess()
    } catch (error) {
      logError('Erreur')
      alert('Erreur lors de la sauvegarde: ' + (error.message || 'Erreur inconnue'))
    } finally {
      setLoading(false)
    }
  }

  return (
    <motion.div
      initial={{ opacity: 0 }}
      animate={{ opacity: 1 }}
      exit={{ opacity: 0 }}
      className="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-3 sm:p-4 md:p-6"
      onClick={onClose}
    >
      <motion.div
        initial={{ scale: 0.95, opacity: 0, y: 20 }}
        animate={{ scale: 1, opacity: 1, y: 0 }}
        exit={{ scale: 0.95, opacity: 0, y: 20 }}
        className="neon-border rounded-xl sm:rounded-2xl p-4 sm:p-6 md:p-8 bg-slate-900 w-full max-w-md max-h-[90vh] sm:max-h-[85vh] overflow-y-auto"
        onClick={(e) => e.stopPropagation()}
      >
        <h2 className="text-2xl sm:text-3xl font-bold text-white mb-4 sm:mb-6">
          {social ? 'Modifier le réseau social' : 'Ajouter un réseau social'}
        </h2>

        <form onSubmit={handleSubmit} className="space-y-4 sm:space-y-6">
          <div>
            <label className="block text-white mb-2">Nom</label>
            <input
              type="text"
              value={formData.name}
              onChange={(e) => setFormData({ ...formData, name: e.target.value })}
              required
              className="w-full px-4 py-3 bg-slate-800 border border-gray-700/30 rounded-lg text-white focus:outline-none focus:border-white transition-colors"
              placeholder="WhatsApp, Instagram, etc."
              autoComplete="off"
            />
          </div>

          <div>
            <label className="block text-white mb-2">Icône (emoji)</label>
            <input
              type="text"
              value={formData.icon}
              onChange={(e) => setFormData({ ...formData, icon: e.target.value })}
              required
              maxLength="2"
              className="w-full px-4 py-3 bg-slate-800 border border-gray-700/30 rounded-lg text-white text-3xl text-center focus:outline-none focus:border-white transition-colors"
              placeholder="💬"
              autoComplete="off"
            />
          </div>

          <div>
            <label className="block text-white mb-2">Description</label>
            <input
              type="text"
              value={formData.description}
              onChange={(e) => setFormData({ ...formData, description: e.target.value })}
              required
              className="w-full px-4 py-3 bg-slate-800 border border-gray-700/30 rounded-lg text-white focus:outline-none focus:border-white transition-colors"
              placeholder="Contactez-nous directement"
              autoComplete="off"
            />
          </div>

          <div>
            <label className="block text-white mb-2">URL / Lien</label>
            <input
              type="url"
              value={formData.url}
              onChange={(e) => setFormData({ ...formData, url: e.target.value })}
              required
              className="w-full px-4 py-3 bg-slate-800 border border-gray-700/30 rounded-lg text-white focus:outline-none focus:border-white transition-colors"
              placeholder="https://wa.me/..."
              autoComplete="off"
            />
          </div>

          <div className="flex space-x-4">
            <button
              type="submit"
              disabled={loading}
              className="flex-1 py-3 bg-gradient-to-r from-purple-600 to-pink-600 rounded-lg text-white font-semibold hover:from-purple-700 hover:to-pink-700 transition-all disabled:opacity-50"
            >
              {loading ? 'Enregistrement...' : 'Enregistrer'}
            </button>
            <button
              type="button"
              onClick={onClose}
              className="flex-1 py-3 bg-gray-700 rounded-lg text-white font-semibold hover:bg-gray-600 transition-colors"
            >
              Annuler
            </button>
          </div>
        </form>
      </motion.div>
    </motion.div>
  )
}

const AdminSocials = () => {
  const [socials, setSocials] = useState([])
  const [loading, setLoading] = useState(true)
  const [showModal, setShowModal] = useState(false)
  const [editingSocial, setEditingSocial] = useState(null)

  useEffect(() => {
    fetchSocials()
  }, [])

  const fetchSocials = async () => {
    try {
      setLoading(true)
      const data = await getAll('socials')
      console.log('[Socials] Données reçues:', data)
      const socialsList = Array.isArray(data) ? data : []
      console.log(`[Socials] ${socialsList.length} réseaux sociaux chargés`)
      setSocials(socialsList)
    } catch (error) {
      console.error('[Socials] Erreur:', error)
      logError('Erreur lors de la récupération des réseaux sociaux:', error)
      setSocials([])
    } finally {
      setLoading(false)
    }
  }

  const handleDelete = async (id) => {
    if (!confirm('Êtes-vous sûr de vouloir supprimer ce réseau social ?')) return

    try {
      await deleteById('socials', id)
      fetchSocials()
    } catch (error) {
      logError('Erreur')
    }
  }

  const handleEdit = (social) => {
    setEditingSocial(social)
    setShowModal(true)
  }

  const handleAdd = () => {
    setEditingSocial(null)
    setShowModal(true)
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
          <h1 className="text-4xl font-bold text-white mb-2">
            Gestion des Réseaux Sociaux
          </h1>
          <p className="text-white">{socials.length} réseau(x) social(aux) au total</p>
        </div>
        <button
          onClick={handleAdd}
          className="px-6 py-3 bg-gradient-to-r from-purple-600 to-pink-600 rounded-lg text-white font-semibold hover:from-purple-700 hover:to-pink-700 transition-all flex items-center space-x-2"
        >
          <span>➕</span>
          <span>Ajouter un réseau social</span>
        </button>
      </div>

      {/* Socials List */}
      <div className="space-y-4">
        {Array.isArray(socials) && socials.map((social) => (
          <motion.div
            key={social.id}
            initial={{ opacity: 0, x: -20 }}
            animate={{ opacity: 1, x: 0 }}
            className="neon-border rounded-xl p-6 bg-slate-900/50 backdrop-blur-sm flex items-center justify-between"
          >
            <div className="flex items-center space-x-4 flex-1">
              <span className="text-4xl">{social.icon}</span>
              <div className="flex-1">
                <h3 className="text-xl font-bold text-white">{social.name}</h3>
                <p className="text-white text-sm">{social.description}</p>
                <a href={social.url} target="_blank" rel="noopener noreferrer" className="text-white text-sm hover:underline">
                  {social.url}
                </a>
              </div>
            </div>
            <div className="flex space-x-2">
              <button
                onClick={() => handleEdit(social)}
                className="px-4 py-2 bg-gray-700/20 border border-gray-600/50 rounded-lg text-white hover:bg-gray-600/30 transition-colors"
              >
                ✏️ Modifier
              </button>
              <button
                onClick={() => handleDelete(social.id)}
                className="px-4 py-2 bg-gray-800/20 border border-gray-600/50 rounded-lg text-white hover:bg-gray-700/30 transition-colors"
              >
                🗑️ Supprimer
              </button>
            </div>
          </motion.div>
        ))}
      </div>

      {/* Modal */}
      <AnimatePresence>
        {showModal && (
          <SocialModal
            social={editingSocial}
            onClose={() => setShowModal(false)}
            onSuccess={() => {
              setShowModal(false)
              fetchSocials()
            }}
          />
        )}
      </AnimatePresence>
      </div>
    </div>
  )
}

export default AdminSocials
