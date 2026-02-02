                </div>
            </main>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileSidebar = document.getElementById('mobile-sidebar');
        const closeSidebarBtn = document.getElementById('close-sidebar');

        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileSidebar.classList.remove('hidden');
                setTimeout(() => {
                    mobileSidebar.querySelector('.sidebar-nav').classList.add('sidebar-open');
                }, 10);
            });
        }

        if (closeSidebarBtn) {
            closeSidebarBtn.addEventListener('click', () => {
                mobileSidebar.querySelector('.sidebar-nav').classList.remove('sidebar-open');
                setTimeout(() => {
                    mobileSidebar.classList.add('hidden');
                }, 300);
            });
        }

        if (mobileSidebar) {
            mobileSidebar.addEventListener('click', (e) => {
                if (e.target === mobileSidebar) {
                    mobileSidebar.querySelector('.sidebar-nav').classList.remove('sidebar-open');
                    setTimeout(() => {
                        mobileSidebar.classList.add('hidden');
                    }, 300);
                }
            });
        }
    </script>

    <!-- Toast Notification Display Script -->
    <script>
        // Display flash messages as toast notifications
        <?php
        $flash = getFlashMessage();
        if ($flash):
            $message = addslashes($flash['message']);
            $type = $flash['type'];
        ?>
            // Wait for toast to be initialized
            if (typeof toast !== 'undefined' && toast) {
                toast.<?= $type ?>('<?= $message ?>');
            } else {
                // If toast is not ready, wait for DOMContentLoaded
                document.addEventListener('DOMContentLoaded', function() {
                    if (typeof toast !== 'undefined' && toast) {
                        toast.<?= $type ?>('<?= $message ?>');
                    } else {
                        console.error('Toast notification system not loaded');
                    }
                });
            }
        <?php endif; ?>
    </script>
</body>
</html>
