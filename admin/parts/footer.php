    </div> <!-- Menutup div #main-content-wrapper -->
    
    <!-- Overlay untuk sidebar mobile -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-20 md:hidden hidden"></div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();

            const menuToggleButton = document.getElementById('menu-toggle-button');
            const sidebar = document.getElementById('sidebar');
            const mainContentWrapper = document.getElementById('main-content-wrapper');
            const overlay = document.getElementById('sidebar-overlay');
            const menuIcon = document.getElementById('menu-icon');
            
            // [PERBAIKAN] Pindahkan deklarasi elemen menu ke sini
            const websiteMenuToggle = document.getElementById('website-menu-toggle');
            const websiteSubmenu = document.getElementById('website-submenu');
            const websiteMenuIcon = document.getElementById('website-menu-icon');
            const appearanceMenuToggle = document.getElementById('appearance-menu-toggle');
            const appearanceSubmenu = document.getElementById('appearance-submenu');
            const appearanceMenuIcon = document.getElementById('appearance-menu-icon');
            
            const adminNameDisplay = document.getElementById('admin-name-display');
            const adminAvatar = document.getElementById('admin-avatar');
            const notificationBtn = document.getElementById('notification-btn');
            const notificationDropdown = document.getElementById('notification-dropdown');
            const notificationDot = document.getElementById('notification-dot');

            const loadAppSettings = () => {
                const savedAdminName = "<?php echo $_SESSION['admin_name'] ?? 'Admin'; ?>";
                const savedAdminAvatar = "<?php echo $_SESSION['admin_avatar'] ?? 'https://placehold.co/40x40/E2E8F0/4A5568?text=A'; ?>";

                if(adminNameDisplay) adminNameDisplay.textContent = savedAdminName;
                if(adminAvatar) adminAvatar.src = savedAdminAvatar;
            };
            loadAppSettings();

            if(notificationBtn) {
                notificationBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    notificationDropdown.classList.toggle('hidden');
                    if(notificationDot) notificationDot.classList.add('hidden'); 
                });
            }

            document.addEventListener('click', (e) => {
                if (notificationDropdown && notificationBtn && !notificationBtn.contains(e.target) && !notificationDropdown.contains(e.target)) {
                    notificationDropdown.classList.add('hidden');
                }
            });

            let isSidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';

            const applyDesktopSidebarState = () => {
                if (isSidebarCollapsed) {
                    sidebar.classList.add('w-20', 'sidebar-collapsed');
                    sidebar.classList.remove('w-64');
                    mainContentWrapper.classList.add('md:ml-20');
                    mainContentWrapper.classList.remove('md:ml-64');
                } else {
                    sidebar.classList.add('w-64');
                    sidebar.classList.remove('w-20', 'sidebar-collapsed');
                    mainContentWrapper.classList.add('md:ml-64');
                    mainContentWrapper.classList.remove('md:ml-20');
                }
                menuIcon.setAttribute('data-lucide', isSidebarCollapsed ? 'chevrons-right' : 'menu');
                lucide.createIcons();
            };

            const toggleSidebar = () => {
                const isMobile = window.innerWidth < 768;
                if (isMobile) {
                    sidebar.classList.toggle('-translate-x-full');
                    overlay.classList.toggle('hidden');
                    menuIcon.setAttribute('data-lucide', sidebar.classList.contains('-translate-x-full') ? 'menu' : 'x');
                } else {
                    isSidebarCollapsed = !isSidebarCollapsed;
                    localStorage.setItem('sidebarCollapsed', isSidebarCollapsed);
                    applyDesktopSidebarState();
                }
                lucide.createIcons();
            };

            const adjustUiForScreenSize = () => {
                const isMobile = window.innerWidth < 768;
                if (isMobile) {
                    isSidebarCollapsed = false;
                    sidebar.classList.remove('w-20', 'sidebar-collapsed', '-translate-x-full');
                    sidebar.classList.add('w-64', '-translate-x-full');
                    mainContentWrapper.classList.remove('md:ml-20', 'md:ml-64');
                    overlay.classList.add('hidden');
                    menuIcon.setAttribute('data-lucide', 'menu');
                } else {
                    sidebar.classList.remove('-translate-x-full');
                    overlay.classList.add('hidden');
                    applyDesktopSidebarState();
                }
                lucide.createIcons();
            };

            if(menuToggleButton) menuToggleButton.addEventListener('click', toggleSidebar);
            if(overlay) overlay.addEventListener('click', toggleSidebar);
            window.addEventListener('resize', adjustUiForScreenSize);

            const toggleSubmenu = (submenu, icon) => {
                if(!submenu || !icon) return;
                const isOpen = submenu.style.maxHeight && submenu.style.maxHeight !== "0px";
                icon.classList.toggle('rotate-180', !isOpen);
                if (isOpen) {
                    submenu.style.maxHeight = null;
                } else {
                    submenu.style.maxHeight = submenu.scrollHeight + "px";
                }
            };
            
            // [PERBAIKAN] Tambahkan pengecekan sebelum menambahkan event listener
            if(websiteMenuToggle) {
                websiteMenuToggle.addEventListener('click', (e) => {
                    e.stopPropagation();
                    toggleSubmenu(websiteSubmenu, websiteMenuIcon);
                });
            }

            if(appearanceMenuToggle) {
                appearanceMenuToggle.addEventListener('click', (e) => {
                    e.stopPropagation();
                    toggleSubmenu(appearanceSubmenu, appearanceMenuIcon);
                    setTimeout(() => {
                        if (websiteSubmenu && websiteSubmenu.style.maxHeight) {
                            websiteSubmenu.style.maxHeight = websiteSubmenu.scrollHeight + "px";
                        }
                    }, 300);
                });
            }

            const setActiveMenu = () => {
                const urlParams = new URLSearchParams(window.location.search);
                const currentPage = urlParams.get('page') || 'dashboard';

                document.querySelectorAll('nav a, nav button').forEach(el => {
                    el.classList.remove('text-blue-600', 'bg-blue-50', 'font-semibold');
                });
                document.querySelectorAll('nav .submenu a').forEach(el => {
                    el.classList.remove('font-semibold', 'bg-gray-100');
                });

                const activeLink = document.querySelector(`a[data-menu-item="${currentPage}"]`);
                if (activeLink) {
                    if (!activeLink.closest('.submenu')) {
                        activeLink.classList.add('text-blue-600', 'bg-blue-50', 'font-semibold');
                    } else {
                        activeLink.classList.add('text-blue-600', 'font-semibold', 'bg-gray-100');
                        
                        const parentSubmenu = activeLink.closest('.submenu');
                        if (parentSubmenu) {
                            const parentToggle = parentSubmenu.previousElementSibling;
                            if (parentToggle) { // [PERBAIKAN] Cek jika parentToggle ada
                                const parentIcon = parentToggle.querySelector('i[data-lucide="chevron-down"]');
                                parentToggle.classList.add('text-blue-600', 'bg-blue-50', 'font-semibold');
                                parentSubmenu.style.maxHeight = parentSubmenu.scrollHeight + "px";
                                if(parentIcon) parentIcon.classList.add('rotate-180');

                                const grandParentSubmenu = parentSubmenu.closest('.submenu:not(#' + parentSubmenu.id + ')');
                                 if (grandParentSubmenu) {
                                     const grandParentToggle = grandParentSubmenu.previousElementSibling;
                                     if (grandParentToggle) { // [PERBAIKAN] Cek jika grandParentToggle ada
                                         const grandParentIcon = grandParentToggle.querySelector('i[data-lucide="chevron-down"]');
                                         grandParentToggle.classList.add('text-blue-600', 'bg-blue-50', 'font-semibold');
                                         grandParentSubmenu.style.maxHeight = grandParentSubmenu.scrollHeight + parentSubmenu.scrollHeight + "px";
                                          if(grandParentIcon) grandParentIcon.classList.add('rotate-180');
                                     }
                                 }
                            }
                        }
                    }
                }
            };
            
            adjustUiForScreenSize();
            setActiveMenu();
        });
    </script>
</body>
</html>
