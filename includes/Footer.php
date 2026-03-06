<footer class="footer mt-auto py-3 bg-light">
        <div class="container-fluid">
            <div class="text-center text-muted">
                <small>&copy; 2026 Rumah Edukasi Kenanga Indramayu. All rights reserved.</small>
            </div>
        </div>
    </footer>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Initialize DataTables
        $(document).ready(function() {
            if ($('.datatable').length) {
                $('.datatable').DataTable({
                    "language": {
                        "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json"
                    },
                    "pageLength": 10,
                    "ordering": true,
                    "searching": true
                });
            }
        });
        
        // Auto-hide alerts
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
        
        // Confirm delete
        $('.btn-delete').on('click', function(e) {
            if (!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                e.preventDefault();
            }
        });
    </script>
    
    <!-- Mobile Responsive JS v4.0 - FIXED -->
    <script>
    (function() {
        'use strict';
        
        // Only run on mobile
        if (window.innerWidth > 1024) {
            console.log('✅ Desktop mode - Mobile JS skipped');
            return;
        }
        
        console.log('📱 Mobile JS v4.0 Loading...');
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
        
        function init() {
            console.log('📱 Screen:', window.innerWidth + 'px');
            
            // Fix overflow
            fixOverflow();
            
            // Setup menu
            setupMenu();
            
            // Resize handler
            var resizeTimer;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function() {
                    if (window.innerWidth <= 1024 && !document.querySelector('.mobile-menu-toggle')) {
                        setupMenu();
                    } else if (window.innerWidth > 1024) {
                        removeMenu();
                    }
                }, 250);
            });
            
            console.log('✅ Mobile JS Ready');
        }
        
        function fixOverflow() {
            document.documentElement.style.overflowX = 'hidden';
            document.body.style.overflowX = 'hidden';
        }
        
        function setupMenu() {
            if (document.querySelector('.mobile-menu-toggle')) return;
            
            var btn = document.createElement('button');
            btn.className = 'mobile-menu-toggle';
            btn.innerHTML = '<i class="bi bi-list" style="font-size:1.5rem"></i>';
            btn.onclick = toggleMenu;
            
            var overlay = document.createElement('div');
            overlay.className = 'sidebar-overlay';
            overlay.onclick = closeMenu;
            
            document.body.insertBefore(btn, document.body.firstChild);
            document.body.insertBefore(overlay, document.body.firstChild);
            
            // Close on nav link click
            document.querySelectorAll('.sidebar .nav-link').forEach(function(link) {
                link.addEventListener('click', function() {
                    setTimeout(closeMenu, 200);
                });
            });
            
            console.log('✅ Menu created');
        }
        
        function toggleMenu() {
            var sidebar = document.querySelector('.sidebar');
            if (!sidebar) return;
            
            if (sidebar.classList.contains('show')) {
                closeMenu();
            } else {
                openMenu();
            }
        }
        
        function openMenu() {
            var sidebar = document.querySelector('.sidebar');
            var overlay = document.querySelector('.sidebar-overlay');
            var btn = document.querySelector('.mobile-menu-toggle');
            
            if (!sidebar || !overlay) return;
            
            sidebar.classList.add('show');
            overlay.classList.add('show');
            document.body.style.overflow = 'hidden';
            
            if (btn) {
                btn.innerHTML = '<i class="bi bi-x" style="font-size:1.5rem"></i>';
            }
        }
        
        function closeMenu() {
            var sidebar = document.querySelector('.sidebar');
            var overlay = document.querySelector('.sidebar-overlay');
            var btn = document.querySelector('.mobile-menu-toggle');
            
            if (!sidebar || !overlay) return;
            
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
            document.body.style.overflow = '';
            
            if (btn) {
                btn.innerHTML = '<i class="bi bi-list" style="font-size:1.5rem"></i>';
            }
        }
        
        function removeMenu() {
            var btn = document.querySelector('.mobile-menu-toggle');
            var overlay = document.querySelector('.sidebar-overlay');
            var sidebar = document.querySelector('.sidebar');
            
            if (btn) btn.remove();
            if (overlay) overlay.remove();
            if (sidebar) sidebar.classList.remove('show');
            
            document.body.style.overflow = '';
        }
        
    })();
    </script>
</body>
</html>