import React, { createContext, useContext, useState, useEffect } from 'react'

const CartContext = createContext()

export const useCart = () => {
  const context = useContext(CartContext)
  if (!context) {
    throw new Error('useCart must be used within CartProvider')
  }
  return context
}

export const CartProvider = ({ children }) => {
  const [cart, setCart] = useState([])
  const [promoCode, setPromoCode] = useState('')
  const [promoDiscount, setPromoDiscount] = useState(0)

  // Charger le panier depuis localStorage
  useEffect(() => {
    const savedCart = localStorage.getItem('cart')
    if (savedCart) {
      try {
        setCart(JSON.parse(savedCart))
      } catch (e) {
        console.error('Erreur chargement panier:', e)
      }
    }
  }, [])

  // Sauvegarder le panier dans localStorage
  useEffect(() => {
    localStorage.setItem('cart', JSON.stringify(cart))
  }, [cart])

  // Ajouter un produit au panier
  const addToCart = (product, variant, quantity = 1) => {
    setCart(prevCart => {
      // Vérifier si le produit avec cette variante existe déjà
      const existingIndex = prevCart.findIndex(
        item => item.product.id === product.id && item.variant.name === variant.name
      )

      if (existingIndex > -1) {
        // Augmenter la quantité
        const newCart = [...prevCart]
        newCart[existingIndex].quantity += quantity
        return newCart
      } else {
        // Ajouter un nouveau produit
        return [...prevCart, { product, variant, quantity }]
      }
    })
  }

  // Retirer un produit du panier
  const removeFromCart = (productId, variantName) => {
    setCart(prevCart =>
      prevCart.filter(
        item => !(item.product.id === productId && item.variant.name === variantName)
      )
    )
  }

  // Mettre à jour la quantité
  const updateQuantity = (productId, variantName, quantity) => {
    if (quantity <= 0) {
      removeFromCart(productId, variantName)
      return
    }

    setCart(prevCart =>
      prevCart.map(item =>
        item.product.id === productId && item.variant.name === variantName
          ? { ...item, quantity }
          : item
      )
    )
  }

  // Vider le panier
  const clearCart = () => {
    setCart([])
    setPromoCode('')
    setPromoDiscount(0)
  }

  // Calculer le sous-total
  const getSubtotal = () => {
    return cart.reduce((total, item) => {
      // Extraire le prix numérique
      const price = typeof item.variant.price === 'string'
        ? parseFloat(item.variant.price.replace(/[^0-9.]/g, ''))
        : item.variant.price
      return total + (price * item.quantity)
    }, 0)
  }

  // Appliquer le code promo
  const applyPromoCode = async (code) => {
    try {
      const { getAll } = await import('../utils/api')
      const promos = await getAll('promos')
      
      if (!promos || promos.length === 0) {
        return { success: false, message: 'Aucun code promo disponible' }
      }

      const promo = promos.find(p => 
        p.code && p.code.toLowerCase() === code.toLowerCase() && p.enabled
      )

      if (!promo) {
        return { success: false, message: 'Code promo invalide' }
      }

      // Vérifier le montant minimum
      const subtotal = getSubtotal()
      const minAmount = Number(promo.minAmount) || 0
      
      if (minAmount > 0 && subtotal < minAmount) {
        return { 
          success: false, 
          message: `Montant minimum requis : ${minAmount.toFixed(2)}€ (vous avez ${subtotal.toFixed(2)}€)` 
        }
      }

      setPromoCode(code)
      setPromoDiscount(Number(promo.discount) || 0)
      
      return { 
        success: true, 
        message: `Code promo appliqué ! -${promo.discount}€`,
        discount: promo.discount 
      }
    } catch (error) {
      console.error('Erreur application code promo:', error)
      return { success: false, message: 'Erreur lors de l\'application du code' }
    }
  }

  // Retirer le code promo
  const removePromoCode = () => {
    setPromoCode('')
    setPromoDiscount(0)
  }

  // Calculer le total avec réduction (montant fixe)
  const getTotal = (serviceFee = 0) => {
    const subtotal = getSubtotal()
    const discount = promoDiscount // Montant fixe en euros
    return Math.max(0, subtotal - discount + serviceFee)
  }

  // Nombre total d'articles
  const getTotalItems = () => {
    return cart.reduce((total, item) => total + item.quantity, 0)
  }

  const value = {
    cart,
    addToCart,
    removeFromCart,
    updateQuantity,
    clearCart,
    getSubtotal,
    getTotal,
    getTotalItems,
    promoCode,
    promoDiscount,
    applyPromoCode,
    removePromoCode
  }

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>
}
