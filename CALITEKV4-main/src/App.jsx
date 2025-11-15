import React, { useEffect, useState } from 'react'
import { BrowserRouter as Router, Routes, Route } from 'react-router-dom'
import Home from './pages/Home'
import Categories from './pages/Categories'
import Products from './pages/Products'
import ProductDetail from './pages/ProductDetail'
import Cart from './pages/Cart'
import Contact from './pages/Contact'
import Reviews from './pages/Reviews'
import DynamicBackground from './components/DynamicBackground'
import MaintenanceMode from './components/MaintenanceMode'
import MobileOnly from './components/MobileOnly'
import EventTheme from './components/EventTheme'
import ColorTheme from './components/ColorTheme'
import LoadingScreen from './components/LoadingScreen'
import { CartProvider } from './contexts/CartContext'
import { enableProtection } from './utils/protection'

function App() {
  const [showLoading, setShowLoading] = useState(true)

  // Charger le nom de la boutique pour le titre du navigateur
  useEffect(() => {
    const updateTitle = async () => {
      try {
        const { getById } = await import('./utils/api')
        const settings = await getById('settings', 'general')
        if (settings && settings.value && settings.value.shopName) {
          document.title = `${settings.value.shopName} - Boutique`
        }
      } catch (error) {
        console.error('Error loading shop name:', error)
      }
    }
    setTimeout(updateTitle, 1000)
  }, [])

  // Police par défaut
  useEffect(() => {
    document.documentElement.style.setProperty('--title-font', "'Playfair Display'")
  }, [])

  // Activer la protection contre le vol de contenu
  useEffect(() => {
    enableProtection()
  }, [])

  return (
    <Router>
      <CartProvider>
        <ColorTheme>
          <EventTheme>
            {/* Charger DynamicBackground immédiatement pour que l'image s'affiche dès le début */}
            <DynamicBackground />
            {showLoading && <LoadingScreen onComplete={() => setShowLoading(false)} />}
            {!showLoading && (
              <MobileOnly>
                <MaintenanceMode>
                  <Routes>
                    <Route path="/" element={<Home />} />
                    <Route path="/categories" element={<Categories />} />
                    <Route path="/products" element={<Products />} />
                    <Route path="/products/:id" element={<ProductDetail />} />
                    <Route path="/cart" element={<Cart />} />
                    <Route path="/contact" element={<Contact />} />
                    <Route path="/reviews" element={<Reviews />} />
                  </Routes>
                </MaintenanceMode>
              </MobileOnly>
            )}
          </EventTheme>
        </ColorTheme>
      </CartProvider>
    </Router>
  )
}

export default App
