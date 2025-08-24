<?php
// File ini menggunakan variabel global $site_settings dari index.php
global $site_settings; 
?>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white">
        <div class="container mx-auto px-6 py-12">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h3 class="text-lg font-semibold mb-4">Tentang Kami</h3>
                    <p class="text-gray-400 text-sm"><?php echo htmlspecialchars($site_settings['tagline']); ?></p>
                </div>
                <div>
                    <h3 class="text-lg font-semibold mb-4">Kontak</h3>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li class="flex items-start"><i data-lucide="map-pin" class="w-4 h-4 mr-2 mt-1 flex-shrink-0"></i><span><?php echo htmlspecialchars($site_settings['contactAddress']); ?></span></li>
                        <li class="flex items-center"><i data-lucide="mail" class="w-4 h-4 mr-2"></i><a href="mailto:<?php echo htmlspecialchars($site_settings['contactEmail']); ?>" class="hover:text-white"><?php echo htmlspecialchars($site_settings['contactEmail']); ?></a></li>
                        <li class="flex items-center"><i data-lucide="phone" class="w-4 h-4 mr-2"></i><span><?php echo htmlspecialchars($site_settings['contactPhone']); ?></span></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-lg font-semibold mb-4">Ikuti Kami</h3>
                    <div id="footer-socials" class="flex space-x-4">
                         <?php if (!empty($site_settings['socialFacebook']) && $site_settings['socialFacebook'] !== '#'): ?>
                            <a href="<?php echo htmlspecialchars($site_settings['socialFacebook']); ?>" target="_blank" class="text-gray-400 hover:text-white"><i data-lucide="facebook" class="w-6 h-6"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($site_settings['socialInstagram']) && $site_settings['socialInstagram'] !== '#'): ?>
                            <a href="<?php echo htmlspecialchars($site_settings['socialInstagram']); ?>" target="_blank" class="text-gray-400 hover:text-white"><i data-lucide="instagram" class="w-6 h-6"></i></a>
                        <?php endif; ?>
                         <?php if (!empty($site_settings['socialYoutube']) && $site_settings['socialYoutube'] !== '#'): ?>
                            <a href="<?php echo htmlspecialchars($site_settings['socialYoutube']); ?>" target="_blank" class="text-gray-400 hover:text-white"><i data-lucide="youtube" class="w-6 h-6"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($site_settings['socialTiktok']) && $site_settings['socialTiktok'] !== '#'): ?>
                            <a href="<?php echo htmlspecialchars($site_settings['socialTiktok']); ?>" target="_blank" class="text-gray-400 hover:text-white"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.52.02C13.84 0 15.14.01 16.44 0c.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-2.43.05-4.86-.95-6.69-2.8-1.83-1.85-2.86-4.3-2.83-6.91.05-2.51 1.04-4.96 2.86-6.78 1.8-1.8 4.23-2.82 6.7-2.86.03 1.46-.04 2.92-.02 4.38-.01 1.39.57 2.78 1.66 3.79 1.07 1 2.64 1.48 4.1 1.41V2.82c-1.14.02-2.28.02-3.42 0-1.22-.02-2.45-.34-3.6-.97-1.22-.65-2.32-1.56-3.21-2.68C3.04 3.15 2.1 4.7 1.96 6.36c-.07 1.55-.07 3.11.02 4.66.09 1.57.54 3.12 1.36 4.48 1.31 2.18 3.54 3.65 6.01 4.13 2.59.5 5.23-.19 7.37-1.82 2.14-1.64 3.5-4.1 3.56-6.69.03-1.3-.01-2.6-.09-3.89-.08-1.25-.39-2.48-.95-3.61-1.1-2.11-3.15-3.66-5.46-4.13-1.1-.22-2.21-.33-3.33-.35-.25-.01-.5-.01-.75-.01z"/></svg></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="mt-12 border-t border-gray-700 pt-6 text-center text-sm text-gray-500">
                <p><?php echo htmlspecialchars($site_settings['copyright']); ?></p>
            </div>
        </div>
    </footer>

    <!-- Widget Kontak Masuk -->
    <div class="fixed bottom-6 right-6 z-40">
        <button id="chat-widget-button" class="bg-green-600 hover:bg-green-700 text-white w-14 h-14 rounded-full shadow-lg flex items-center justify-center">
            <i data-lucide="message-square" class="w-7 h-7"></i>
        </button>
        <div id="chat-widget" class="hidden absolute bottom-20 right-0 w-80 bg-white rounded-xl shadow-2xl transform translate-y-4 opacity-0">
            <!-- Konten Widget Chat akan di-handle oleh JavaScript -->
        </div>
    </div>

    <!-- Memuat file JavaScript utama -->
    <script src="<?php echo base_url('assets/js/script.js'); ?>"></script>
</body>
</html>
