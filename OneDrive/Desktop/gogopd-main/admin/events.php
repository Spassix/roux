<?php
require_once __DIR__ . '/config.php';
checkAuth();

require_once __DIR__ . '/../supabase_client.php';

$events = [];
$error = null;
$success = null;

// Noms des événements
$eventNames = [
    'noel' => 'Noël',
    'halloween' => 'Halloween',
    'st-valentin' => 'St-Valentin',
    'paques' => 'Pâques',
    'nouvel-an' => 'Nouvel An'
];

// Gérer les actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Détecter quel événement est activé (via le bouton radio)
    $activatedEvent = $_POST['active_event'] ?? null;
    
    // Si aucun événement n'est sélectionné, désactiver tous les événements
    if ($activatedEvent === '') {
        // Désactiver tous les événements dans Supabase
        try {
            $allEvents = $supabase->request('GET', 'season_events', null, true);
            foreach ($allEvents as $event) {
                $supabase->request('PATCH', 'season_events?id=eq.' . $event['id'], [
                    'enabled' => false,
                    'updated_at' => date('Y-m-d\TH:i:s.u\Z')
                ], true);
            }
            $success = 'Tous les événements ont été désactivés';
        } catch (Exception $e) {
            $error = 'Erreur lors de la désactivation: ' . $e->getMessage();
        }
    } elseif ($activatedEvent !== null && isset($eventNames[$activatedEvent])) {
        // Si un événement est activé, désactiver tous les autres
        try {
            $allEvents = $supabase->request('GET', 'season_events', null, true);
            
            // D'abord, désactiver tous les événements
            foreach ($allEvents as $event) {
                $supabase->request('PATCH', 'season_events?id=eq.' . $event['id'], [
                    'enabled' => false,
                    'updated_at' => date('Y-m-d\TH:i:s.u\Z')
                ], true);
            }
            
            // Puis, activer l'événement sélectionné
            $selectedEvent = array_filter($allEvents, fn($e) => $e['name'] === $eventNames[$activatedEvent]);
            if (!empty($selectedEvent)) {
                $event = reset($selectedEvent);
                
                // Récupérer les dates du formulaire
                $startDate = $_POST['start_date_' . $activatedEvent] ?? '';
                $endDate = $_POST['end_date_' . $activatedEvent] ?? '';
                
                $supabase->request('PATCH', 'season_events?id=eq.' . $event['id'], [
                    'enabled' => true,
                    'start_date' => $startDate ?: null,
                    'end_date' => $endDate ?: null,
                    'updated_at' => date('Y-m-d\TH:i:s.u\Z')
                ], true);
                
                $success = 'Événement "' . $eventNames[$activatedEvent] . '" activé avec succès';
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'activation: ' . $e->getMessage();
        }
    }
}

try {
    $allEvents = $supabase->request('GET', 'season_events?order=name.asc', null, true);
    
    // Créer un tableau associatif par nom
    foreach ($allEvents as $event) {
        $key = array_search($event['name'], $eventNames);
        if ($key !== false) {
            $events[$key] = $event;
        }
    }
    
    // S'assurer que tous les événements existent (créer s'ils n'existent pas)
    foreach ($eventNames as $key => $name) {
        if (!isset($events[$key])) {
            try {
                $newEvent = $supabase->request('POST', 'season_events', [
                    'name' => $name,
                    'enabled' => false,
                    'created_at' => date('Y-m-d\TH:i:s.u\Z'),
                    'updated_at' => date('Y-m-d\TH:i:s.u\Z')
                ], true);
                $events[$key] = $newEvent;
            } catch (Exception $e) {
                // Ignorer si l'événement existe déjà
            }
        }
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Trouver l'événement actif
$activeEvent = null;
foreach ($events as $event) {
    if ($event['enabled'] ?? false) {
        $activeEvent = $event['name'];
        break;
    }
}

$pageTitle = 'Événements Saisonniers - Panel Admin';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="../shop/assets/css/style.css">
    <style>
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
            background: #000;
        }
        .admin-sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 18rem;
            background: #000;
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            z-index: 50;
            overflow-y: auto;
        }
        .admin-content {
            margin-left: 18rem;
            flex: 1;
            min-height: 100vh;
            padding: 2rem;
        }
        .page-header {
            margin-bottom: 2rem;
        }
        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.5rem;
        }
        .page-subtitle {
            color: #9ca3af;
            font-size: 0.875rem;
        }
        .info-box {
            background: rgba(59, 130, 246, 0.1);
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 0.75rem;
            padding: 1rem;
            margin-bottom: 2rem;
            color: #fff;
        }
        .info-box p {
            margin: 0;
            font-size: 0.875rem;
        }
        .events-form {
            background: rgba(15, 23, 42, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 1rem;
            padding: 2rem;
            backdrop-filter: blur(4px);
        }
        .event-card {
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .event-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .event-name {
            font-size: 1.25rem;
            font-weight: 600;
            color: #fff;
            flex: 1;
        }
        .radio-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .radio-input {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        .radio-label {
            color: #fff;
            cursor: pointer;
            font-size: 0.875rem;
        }
        .date-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 1rem;
        }
        .date-input-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .date-input-group label {
            color: #9ca3af;
            font-size: 0.875rem;
        }
        .date-input-group input {
            padding: 0.5rem;
            background: rgba(30, 41, 59, 1);
            border: 1px solid rgba(75, 85, 99, 0.3);
            border-radius: 0.5rem;
            color: #fff;
            font-size: 0.875rem;
        }
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1rem;
        }
        .btn-primary {
            background: linear-gradient(to right, #9333ea, #ec4899);
            color: #fff;
        }
        .btn-primary:hover {
            opacity: 0.9;
        }
        .btn-secondary {
            background: rgba(55, 65, 81, 1);
            color: #fff;
            text-decoration: none;
            display: inline-block;
        }
        .btn-secondary:hover {
            background: rgba(75, 85, 99, 1);
        }
        .error-message, .success-message {
            padding: 1rem;
            border-radius: 0.75rem;
            margin-bottom: 1.5rem;
        }
        .error-message {
            background: rgba(127, 29, 29, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: rgba(248, 113, 113, 1);
        }
        .success-message {
            background: rgba(20, 83, 45, 0.2);
            border: 1px solid rgba(34, 197, 94, 0.5);
            color: rgba(74, 222, 128, 1);
        }
        @media (max-width: 1024px) {
            .admin-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease-in-out;
            }
            .admin-sidebar.open {
                transform: translateX(0);
            }
            .admin-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 4rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <button id="mobile-menu-btn" 
                style="position: fixed; top: 1rem; left: 1rem; z-index: 60; padding: 0.75rem; background: #000; border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; color: #fff; display: none; cursor: pointer;"
                onclick="document.querySelector('.admin-sidebar').classList.toggle('open'); document.getElementById('mobile-overlay').style.display = document.querySelector('.admin-sidebar').classList.contains('open') ? 'block' : 'none';">
            <span style="font-size: 1.5rem;">☰</span>
        </button>
        <div id="mobile-overlay" 
             style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.6); z-index: 40; backdrop-filter: blur(4px);"
             onclick="document.querySelector('.admin-sidebar').classList.remove('open'); document.getElementById('mobile-overlay').style.display = 'none';"></div>
        <?php include __DIR__ . '/components/sidebar.php'; ?>
        <main class="admin-content">
            <div class="page-header">
                <h1 class="page-title">Événements Saisonniers</h1>
                <p class="page-subtitle">Gérer les événements saisonniers de la boutique</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <p>Erreur: <?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message">
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
            <?php endif; ?>
            
            <div class="info-box">
                <p><strong>ℹ️ Information :</strong> Un seul événement peut être actif à la fois. Lorsqu'un événement est activé, tous les autres sont automatiquement désactivés.</p>
            </div>
            
            <form method="POST" class="events-form">
                <!-- Carte "Aucun événement" -->
                <div class="event-card" style="background: rgba(30, 41, 59, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); margin-bottom: 1.5rem;">
                    <div class="event-header">
                        <div style="display: flex; align-items: center; gap: 0.75rem; flex: 1;">
                            <div style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background: rgba(239, 68, 68, 0.15); border-radius: 50%; border: 2px solid rgba(239, 68, 68, 0.3); flex-shrink: 0;">
                                <span style="font-size: 1.25rem; color: #ef4444;">🚫</span>
                            </div>
                            <div style="flex: 1;">
                                <div class="event-name" style="margin-bottom: 0.25rem; font-size: 1.125rem; font-weight: 600;">Aucun événement</div>
                                <div style="color: #9ca3af; font-size: 0.875rem; line-height: 1.4;">Désactiver tous les événements saisonniers</div>
                            </div>
                        </div>
                        <div class="radio-group">
                            <input type="radio" 
                                   name="active_event" 
                                   id="event_none" 
                                   value=""
                                   class="radio-input"
                                   <?php echo ($activeEvent === null || $activeEvent === '') ? 'checked' : ''; ?>>
                            <label for="event_none" class="radio-label" style="font-weight: 500;">
                                Désactiver tout
                            </label>
                        </div>
                    </div>
                </div>
                
                <?php foreach ($eventNames as $key => $name): 
                    $event = $events[$key] ?? null;
                    $isActive = $event && ($event['enabled'] ?? false) && $event['name'] === $activeEvent;
                ?>
                    <div class="event-card">
                        <div class="event-header">
                            <div class="event-name"><?php echo htmlspecialchars($name); ?></div>
                            <div class="radio-group">
                                <input type="radio" 
                                       name="active_event" 
                                       id="event_<?php echo $key; ?>" 
                                       value="<?php echo $key; ?>"
                                       class="radio-input"
                                       <?php echo $isActive ? 'checked' : ''; ?>>
                                <label for="event_<?php echo $key; ?>" class="radio-label">
                                    <?php echo $isActive ? 'Actif' : 'Activer'; ?>
                                </label>
                            </div>
                        </div>
                        <div class="date-inputs">
                            <div class="date-input-group">
                                <label>Date de début</label>
                                <input type="date" 
                                       name="start_date_<?php echo $key; ?>" 
                                       value="<?php echo htmlspecialchars($event['start_date'] ?? ''); ?>"
                                       required>
                            </div>
                            <div class="date-input-group">
                                <label>Date de fin</label>
                                <input type="date" 
                                       name="end_date_<?php echo $key; ?>" 
                                       value="<?php echo htmlspecialchars($event['end_date'] ?? ''); ?>"
                                       required>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                    <a href="dashboard.php" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
            
            <script>
                // Auto-submit quand on change de radio button
                document.querySelectorAll('input[type="radio"][name="active_event"]').forEach(radio => {
                    radio.addEventListener('change', function() {
                        // Optionnel: auto-submit (décommentez si vous voulez)
                        // document.querySelector('.events-form').submit();
                    });
                });
            </script>
        </main>
    </div>
    <script>
        if (window.innerWidth <= 1024) {
            document.getElementById('mobile-menu-btn').style.display = 'block';
        }
        window.addEventListener('resize', function() {
            if (window.innerWidth <= 1024) {
                document.getElementById('mobile-menu-btn').style.display = 'block';
            } else {
                document.getElementById('mobile-menu-btn').style.display = 'none';
                document.querySelector('.admin-sidebar').classList.remove('open');
                document.getElementById('mobile-overlay').style.display = 'none';
            }
        });
    </script>
</body>
</html>
