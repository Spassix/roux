<?php
require_once __DIR__ . '/config.php';
checkAuth();

require_once __DIR__ . '/../supabase_client.php';

$category = null;
$isEdit = false;
$error = null;
$success = null;

// Récupérer la catégorie si on est en mode édition
if (isset($_GET['id'])) {
    $isEdit = true;
    try {
        $categories = $supabase->request('GET', 'categories?order=name.asc', null, true);
        $category = array_filter($categories, fn($c) => $c['id'] == $_GET['id']);
        $category = !empty($category) ? reset($category) : null;
        if (!$category) {
            header('Location: categories.php');
            exit;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Traiter le formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    
    if (empty($name)) {
        $error = 'Le nom de la catégorie est requis';
    } else {
        try {
            $sortOrder = isset($_POST['sort_order']) && is_numeric($_POST['sort_order']) ? intval($_POST['sort_order']) : 0;
            
            $categoryData = [
                'name' => $name,
                'enabled' => isset($_POST['enabled']),
                'sort_order' => $sortOrder,
                'created_at' => $isEdit ? ($category['created_at'] ?? date('Y-m-d\TH:i:s.u\Z')) : date('Y-m-d\TH:i:s.u\Z'),
                'updated_at' => date('Y-m-d\TH:i:s.u\Z')
            ];
            
            if ($isEdit) {
                $categoryData['id'] = $category['id'];
                $supabase->updateCategory($category['id'], $categoryData);
                $success = 'Catégorie modifiée avec succès !';
            } else {
                $supabase->createCategory($categoryData);
                $success = 'Catégorie créée avec succès !';
            }
            
            // Rediriger après 1 seconde
            header('Refresh: 1; url=categories.php');
        } catch (Exception $e) {
            $error = 'Erreur: ' . $e->getMessage();
        }
    }
}

$pageTitle = ($isEdit ? 'Modifier' : 'Ajouter') . ' une catégorie - Panel Admin';
?>
<?php include __DIR__ . '/components/layout.php'; ?>
    <div style="max-width: 800px; margin: 0 auto;">
        <div style="margin-bottom: 2rem;">
            <h1 style="font-size: 2rem; font-weight: 700; color: #fff; margin-bottom: 0.5rem;">
                <?php echo $isEdit ? 'Modifier la catégorie' : 'Ajouter une catégorie'; ?>
            </h1>
            <a href="categories.php" style="color: #8b5cf6; text-decoration: none;">← Retour à la liste</a>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(127, 29, 29, 0.2); border: 1px solid rgba(239, 68, 68, 0.5); border-radius: 0.75rem; padding: 1rem; margin-bottom: 1.5rem;">
                <p style="color: rgba(248, 113, 113, 1);">Erreur: <?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: rgba(20, 83, 45, 0.2); border: 1px solid rgba(34, 197, 94, 0.5); border-radius: 0.75rem; padding: 1rem; margin-bottom: 1.5rem;">
                <p style="color: rgba(74, 222, 128, 1);"><?php echo htmlspecialchars($success); ?></p>
            </div>
        <?php endif; ?>

        <form method="POST" style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 1rem; padding: 2rem; backdrop-filter: blur(4px);">
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <!-- Nom -->
                <div>
                    <label style="display: block; color: #fff; margin-bottom: 0.5rem; font-weight: 500;">Nom de la catégorie *</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>" required
                           style="width: 100%; padding: 0.75rem; background: rgba(30, 41, 59, 1); border: 1px solid rgba(75, 85, 99, 0.3); border-radius: 0.5rem; color: #fff; font-size: 1rem;">
                </div>

                <!-- Position -->
                <div>
                    <label style="display: block; color: #fff; margin-bottom: 0.5rem; font-weight: 500;">Position d'affichage</label>
                    <input type="number" name="sort_order" value="<?php echo htmlspecialchars($category['sort_order'] ?? 0); ?>" min="0" step="1"
                           style="width: 100%; padding: 0.75rem; background: rgba(30, 41, 59, 1); border: 1px solid rgba(75, 85, 99, 0.3); border-radius: 0.5rem; color: #fff; font-size: 1rem;">
                    <p style="color: #fff; opacity: 0.7; font-size: 0.875rem; margin-top: 0.25rem;">Plus le nombre est petit, plus la catégorie apparaîtra en haut (0 = premier)</p>
                </div>

                <!-- Activé -->
                <div>
                    <label style="display: flex; align-items: center; gap: 0.5rem; color: #fff; cursor: pointer;">
                        <input type="checkbox" name="enabled" <?php echo ($category['enabled'] ?? true) ? 'checked' : ''; ?>
                               style="width: 1.25rem; height: 1.25rem; cursor: pointer;">
                        <span>Activer cette catégorie</span>
                    </label>
                    <p style="color: #fff; opacity: 0.7; font-size: 0.875rem; margin-top: 0.25rem; margin-left: 1.75rem;">Si désactivée, la catégorie ne sera pas visible dans les recherches</p>
                </div>

                <!-- Boutons -->
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" style="flex: 1; padding: 0.75rem 1.5rem; background: linear-gradient(to right, #9333ea, #ec4899); color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; font-size: 1rem;">
                        Enregistrer
                    </button>
                    <a href="categories.php" style="flex: 1; padding: 0.75rem 1.5rem; background: rgba(55, 65, 81, 1); color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; text-align: center; text-decoration: none; display: block; font-size: 1rem;">
                        Annuler
                    </a>
                </div>
            </div>
        </form>
    </div>
<?php include __DIR__ . '/components/footer.php'; ?>

