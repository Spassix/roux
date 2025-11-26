<?php
/**
 * Page de blocage WebDev
 * Affichée lorsque des outils développeur sont détectés (DevTools, inspection, etc.)
 * Le blocage est géré côté client (localStorage + cookie)
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accès interdit - WebDev</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top, #111827, #020617 55%, #000 100%);
            color: #f9fafb;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .blocked-container {
            max-width: 480px;
            width: 100%;
            padding: 2.5rem 2rem;
            border-radius: 1.5rem;
            background: rgba(15, 23, 42, 0.95);
            border: 1px solid rgba(248, 113, 113, 0.4);
            box-shadow: 0 24px 80px rgba(0, 0, 0, 0.9);
            text-align: center;
        }
        .blocked-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .blocked-title {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            color: #fecaca;
        }
        .blocked-message {
            font-size: 0.95rem;
            line-height: 1.7;
            color: #e5e7eb;
            margin-bottom: 1.75rem;
        }
        .blocked-hint {
            font-size: 0.8rem;
            color: #9ca3af;
            margin-bottom: 1.5rem;
        }
        .btn-primary {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border-radius: 999px;
            background: linear-gradient(135deg, #f97316, #dc2626);
            color: #fff;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 30px rgba(248, 113, 113, 0.5);
            opacity: 0.95;
        }
        .btn-secondary {
            display: inline-block;
            margin-top: 0.75rem;
            font-size: 0.8rem;
            color: #9ca3af;
            text-decoration: underline;
            cursor: pointer;
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            background: rgba(248, 113, 113, 0.1);
            border: 1px solid rgba(248, 113, 113, 0.4);
            color: #fecaca;
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="blocked-container">
        <div class="blocked-icon">⛔</div>
        <div class="pill">
            <span>Accès développeur détecté</span>
        </div>
        <h1 class="blocked-title">
            Interdiction WebDev
        </h1>
        <p class="blocked-message">
            L'utilisation des outils développeur (DevTools, inspection d'éléments, etc.)
            est strictement interdite sur ce site.<br><br>
            Pour protéger l'architecture et le code, votre accès a été temporairement bloqué.
        </p>
        <p class="blocked-hint">
            Fermez tous les outils développeur, puis videz le stockage du site (cookies / localStorage)
            avant de réessayer. Si vous pensez que c'est une erreur, contactez l'administrateur.
        </p>
        <button class="btn-primary" id="retryBtn">J'ai fermé les outils développeur</button>
    </div>

    <script>
        // Détection légère des DevTools sur la page de blocage
        function isDevToolsOpen() {
            try {
                const threshold = 160;
                const widthDiff = window.outerWidth - window.innerWidth;
                const heightDiff = window.outerHeight - window.innerHeight;
                return widthDiff > threshold || heightDiff > threshold;
            } catch (e) {
                return false;
            }
        }

        // Bouton pour retenter l'accès (redirige vers l'accueil uniquement si DevTools fermés)
        document.getElementById('retryBtn').addEventListener('click', function() {
            if (isDevToolsOpen()) {
                alert("Les outils développeur (DevTools) sont encore ouverts.\nFerme-les complètement puis réessaie.");
                return;
            }
            window.location.href = 'index.php';
        });

    </script>
</body>
</html>


