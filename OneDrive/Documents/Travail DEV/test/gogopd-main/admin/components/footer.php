        </main>
    </div>
    <script>
        // Gestion du menu mobile
        const sidebar = document.querySelector('.admin-sidebar');
        const overlay = document.getElementById('mobile-overlay');
        const menuBtn = document.getElementById('mobile-menu-btn');
        
        function toggleMobileMenu() {
            if (sidebar) {
                sidebar.classList.toggle('open');
                if (overlay) {
                    overlay.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
                }
            }
        }
        
        function closeMobileMenu() {
            if (sidebar) {
                sidebar.classList.remove('open');
            }
            if (overlay) {
                overlay.style.display = 'none';
            }
        }
        
        // Afficher le bouton sur mobile
        function checkMobileMenu() {
            if (window.innerWidth <= 1024) {
                if (menuBtn) menuBtn.style.display = 'block';
            } else {
                if (menuBtn) menuBtn.style.display = 'none';
                closeMobileMenu();
            }
        }
        
        // Vérifier au chargement
        checkMobileMenu();
        
        // Vérifier au redimensionnement
        window.addEventListener('resize', checkMobileMenu);
        
        // Fermer la sidebar quand on clique sur un lien
        if (sidebar) {
            document.querySelectorAll('.admin-sidebar a').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 1024) {
                        closeMobileMenu();
                    }
                });
            });
        }
    </script>
</body>
</html>

