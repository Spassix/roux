/**
 * Protection contre le vol de contenu
 * Désactive le clic droit, la copie, la sélection, etc.
 * Bloque l'accès aux outils de développement
 */

export const enableProtection = () => {
  // Désactiver le clic droit
  document.addEventListener('contextmenu', (e) => {
    e.preventDefault()
    return false
  }, false)

  // Désactiver la sélection de texte
  document.addEventListener('selectstart', (e) => {
    e.preventDefault()
    return false
  }, false)

  // Désactiver le glisser-déposer
  document.addEventListener('dragstart', (e) => {
    e.preventDefault()
    return false
  }, false)

  // Désactiver les raccourcis clavier (Ctrl+C, Ctrl+A, Ctrl+S, F12, etc.)
  const handleKeyDown = (e) => {
    // Ctrl+C, Ctrl+A, Ctrl+S, Ctrl+P, Ctrl+U
    if (e.ctrlKey && (e.key === 'c' || e.key === 'a' || e.key === 's' || e.key === 'p' || e.key === 'u')) {
      e.preventDefault()
      e.stopPropagation()
      return false
    }
    // F12 (DevTools)
    if (e.key === 'F12' || e.keyCode === 123) {
      e.preventDefault()
      e.stopPropagation()
      return false
    }
    // Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+Shift+C (DevTools)
    if (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J' || e.key === 'C' || e.key === 'i' || e.key === 'j' || e.key === 'c')) {
      e.preventDefault()
      e.stopPropagation()
      return false
    }
    // Ctrl+Shift+K (Firefox DevTools)
    if (e.ctrlKey && e.shiftKey && (e.key === 'K' || e.key === 'k')) {
      e.preventDefault()
      e.stopPropagation()
      return false
    }
    // Ctrl+U (Code source)
    if (e.ctrlKey && (e.key === 'U' || e.key === 'u')) {
      e.preventDefault()
      e.stopPropagation()
      return false
    }
    // Ctrl+Shift+Del (Clear storage)
    if (e.ctrlKey && e.shiftKey && e.key === 'Delete') {
      e.preventDefault()
      e.stopPropagation()
      return false
    }
  }
  
  document.addEventListener('keydown', handleKeyDown, true)
  window.addEventListener('keydown', handleKeyDown, true)
  
  // Bloquer aussi keypress et keyup
  document.addEventListener('keypress', (e) => {
    if (e.key === 'F12' || e.keyCode === 123) {
      e.preventDefault()
      e.stopPropagation()
      return false
    }
  }, true)
  
  document.addEventListener('keyup', (e) => {
    if (e.key === 'F12' || e.keyCode === 123) {
      e.preventDefault()
      e.stopPropagation()
      return false
    }
  }, true)

  // Empêcher l'inspection d'éléments (clic droit sur élément)
  document.addEventListener('mousedown', (e) => {
    if (e.button === 2) {
      e.preventDefault()
      return false
    }
  }, false)

  // Désactiver la copie via le menu contextuel
  document.addEventListener('copy', (e) => {
    e.clipboardData.setData('text/plain', '')
    e.preventDefault()
    return false
  }, false)

  // Désactiver le couper
  document.addEventListener('cut', (e) => {
    e.clipboardData.setData('text/plain', '')
    e.preventDefault()
    return false
  }, false)

  // Détection de l'ouverture des DevTools
  let devtoolsDetected = false
  const threshold = 160
  
  const detectDevTools = () => {
    const widthDiff = window.outerWidth - window.innerWidth
    const heightDiff = window.outerHeight - window.innerHeight
    
    if (widthDiff > threshold || heightDiff > threshold) {
      if (!devtoolsDetected) {
        devtoolsDetected = true
        // Bloquer l'accès en affichant un message et en vidant la page
        document.body.innerHTML = '<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100vh;background:#000;color:#fff;font-size:24px;font-family:Arial;text-align:center;padding:20px;"><div style="font-size:48px;margin-bottom:20px;">⚠️</div><div>Accès non autorisé aux outils de développement</div></div>'
        // Empêcher toute interaction
        document.body.style.pointerEvents = 'none'
        document.body.style.userSelect = 'none'
      }
    } else {
      devtoolsDetected = false
    }
  }
  
  // Vérifier périodiquement si les DevTools sont ouverts
  setInterval(detectDevTools, 200)
  
  // Détection via console.log (méthode avancée)
  let devtoolsOpen = false
  const element = new Image()
  Object.defineProperty(element, 'id', {
    get: function() {
      devtoolsOpen = true
      detectDevTools()
    }
  })
  
  setInterval(() => {
    if (!devtoolsDetected) {
      devtoolsOpen = false
      try {
        console.log('%c', element)
        console.clear()
        if (devtoolsOpen) {
          detectDevTools()
        }
      } catch (e) {
        // Ignorer les erreurs
      }
    }
  }, 1000)
  
  // Détection via debugger (méthode avancée)
  setInterval(() => {
    if (!devtoolsDetected) {
      try {
        const start = performance.now()
        debugger
        const end = performance.now()
        if (end - start > 100) {
          detectDevTools()
        }
      } catch (e) {
        // Ignorer les erreurs
      }
    }
  }, 2000)

  // Protection des images (désactiver le glisser)
  const images = document.querySelectorAll('img')
  images.forEach(img => {
    img.addEventListener('dragstart', (e) => {
      e.preventDefault()
      return false
    })
    img.style.userSelect = 'none'
    img.style.webkitUserSelect = 'none'
  })

  // Protection des vidéos
  const videos = document.querySelectorAll('video')
  videos.forEach(video => {
    video.addEventListener('contextmenu', (e) => {
      e.preventDefault()
      return false
    })
    video.setAttribute('controlsList', 'nodownload')
    video.style.userSelect = 'none'
    video.style.webkitUserSelect = 'none'
  })

  // Ajouter un style CSS pour désactiver la sélection
  const style = document.createElement('style')
  style.setAttribute('data-protection', 'true')
  style.textContent = `
    * {
      -webkit-user-select: none !important;
      -moz-user-select: none !important;
      -ms-user-select: none !important;
      user-select: none !important;
      -webkit-touch-callout: none !important;
    }
    
    input, textarea, [contenteditable] {
      -webkit-user-select: text !important;
      -moz-user-select: text !important;
      -ms-user-select: text !important;
      user-select: text !important;
    }
  `
  document.head.appendChild(style)
  
  // Détection via resize (pour les DevTools ouverts via le menu du navigateur - 3 petits points)
  window.addEventListener('resize', () => {
    setTimeout(detectDevTools, 100)
  })
  
  // Détection via focus/blur (certains navigateurs ouvrent les DevTools en perdant le focus)
  window.addEventListener('blur', () => {
    setTimeout(detectDevTools, 100)
  })
  
  // Désactiver console (sans casser le site)
  const noop = () => {}
  const methods = ['log', 'debug', 'info', 'warn', 'error', 'assert', 'dir', 'dirxml', 'group', 'groupEnd', 'time', 'timeEnd', 'count', 'trace', 'profile', 'profileEnd']
  methods.forEach(method => {
    try {
      if (window.console && window.console[method]) {
        window.console[method] = noop
      }
    } catch (e) {
      // Ignorer les erreurs
    }
  })
  
  // Empêcher l'accès aux propriétés sensibles
  try {
    Object.defineProperty(window, '__REACT_DEVTOOLS_GLOBAL_HOOK__', {
      get: function() {
        return undefined
      },
      set: function() {
        return undefined
      }
    })
  } catch (e) {
    // Ignorer les erreurs
  }
}

export const disableProtection = () => {
  // Cette fonction peut être utilisée pour désactiver la protection si nécessaire
  // (par exemple dans le panel admin)
  const style = document.querySelector('style[data-protection]')
  if (style) {
    style.remove()
  }
}
