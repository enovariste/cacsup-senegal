</div><!-- /.main-wrapper -->

    <!-- Footer Statique -->
    <footer class="site-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5 col-md-6">
                    <h5><?= sanitize($site_settings['site_name']) ?></h5>
                    <p class="text-white-50 mt-3">
                        <?= sanitize($site_settings['site_slogan']) ?>. Notre mission est d'œuvrer pour le développement durable, l'éducation et l’épanouissement de la jeunesse.
                    </p>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="text-white fs-5" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-white fs-5" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white fs-5" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#" class="text-white fs-5" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <h5>Navigation Rapide</h5>
                    <ul class="footer-links">
                        <li><a href="<?= BASE_URL ?>"><i class="fas fa-chevron-right me-2"></i>Accueil</a></li>
                        <li><a href="<?= BASE_URL ?>page/mot-du-president"><i class="fas fa-chevron-right me-2"></i>Mot du Président</a></li>
                        <li><a href="<?= BASE_URL ?>page/qui-sommes-nous"><i class="fas fa-chevron-right me-2"></i>Qui sommes-nous?</a></li>
                        <li><a href="<?= BASE_URL ?>page/nos-activites"><i class="fas fa-chevron-right me-2"></i>Nos activités</a></li>
                        <li><a href="<?= BASE_URL ?>seminaires-formations"><i class="fas fa-chevron-right me-2"></i>Séminaires & Formations</a></li>
                        <li><a href="<?= BASE_URL ?>page/contact"><i class="fas fa-chevron-right me-2"></i>Contact</a></li>
                    </ul>
                </div>

                <div class="col-lg-4 col-md-12">
                    <h5>Contactez-nous</h5>
                    <p class="text-white-50 mb-2"><i class="fas fa-map-marker-alt text-success me-2"></i> ICAGI Amadou Mahtar MBOW, Nord Foire - Dakar-SN</p>
                    <p class="text-white-50 mb-2">
                    <p class="text-white-50 mb-2"><i class="fas fa-phone text-success me-2"></i> (+221) 77 144 94 75</p>
                    <div class="mt-3">
                        <a href="<?= BASE_URL ?>admin/login.php" class="btn btn-outline-light btn-sm"><i class="fas fa-lock me-1"></i> Espace Administration</a>
                    </div>
                    <div class="mt-2">
                        <?php
                        try {
                            $visitor_stats = $pdo->query("SELECT * FROM visitor_stats LIMIT 1")->fetch();
                            if ($visitor_stats):
                        ?>
                            <small class="text-white-50">
                                <i class="fas fa-eye me-1"></i> Visiteurs: <?= number_format($visitor_stats['unique_visitors']) ?> | 
                                <i class="fas fa-chart-line me-1"></i> Vues: <?= number_format($visitor_stats['total_visits']) ?>
                            </small>
                        <?php 
                            endif;
                        } catch (Exception $e) {
                            // Silently fail if tables don't exist
                        }
                        ?>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <p class="mb-0">&copy; <?= date('Y') ?> <?= sanitize($site_settings['site_name']) ?>. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp Button -->
    <a href="https://wa.me/221771449475" target="_blank" rel="noopener noreferrer" class="whatsapp-float">
        <i class="fab fa-whatsapp"></i>
    </a>

    <style>
        .whatsapp-float {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background-color: #25d366;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
            z-index: 9999;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        .whatsapp-float:hover {
            background-color: #20ba5a;
            transform: scale(1.1);
            box-shadow: 0 6px 14px rgba(0, 0, 0, 0.4);
        }
    </style>

    <!-- JS Bootstrap 5 CDN & Main JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Gallery Viewer -->
    <div id="galleryModal" class="gallery-modal" style="display: none;">
        <div class="gallery-content">
            <button class="gallery-close" onclick="closeGallery()">&times;</button>
            <button class="gallery-prev" onclick="prevImage()">&#10094;</button>
            <img id="galleryImage" src="" alt="">
            <button class="gallery-next" onclick="nextImage()">&#10095;</button>
            <div class="gallery-caption" id="galleryCaption"></div>
        </div>
    </div>
    
    <style>
        .gallery-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.95);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
        }
        .gallery-content {
            position: relative;
            max-width: 90%;
            max-height: 90%;
        }
        .gallery-content img {
            max-width: 100%;
            max-height: 80vh;
            display: block;
            margin: 0 auto;
        }
        .gallery-close, .gallery-prev, .gallery-next {
            position: absolute;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            font-size: 30px;
            padding: 15px 20px;
            cursor: pointer;
            border-radius: 50%;
            transition: all 0.3s;
        }
        .gallery-close:hover, .gallery-prev:hover, .gallery-next:hover {
            background: rgba(255, 255, 255, 0.4);
        }
        .gallery-close {
            top: -50px;
            right: 0;
            font-size: 40px;
        }
        .gallery-prev {
            left: -60px;
            top: 50%;
            transform: translateY(-50%);
        }
        .gallery-next {
            right: -60px;
            top: 50%;
            transform: translateY(-50%);
        }
        .gallery-caption {
            text-align: center;
            color: white;
            margin-top: 15px;
            font-size: 18px;
        }
    </style>
    
    <script>
        let galleryImages = [];
        let currentIndex = 0;
        
        function openGallery(imageSrc, title) {
            // Collect all gallery images
            galleryImages = [];
            document.querySelectorAll('.gallery-item img').forEach((img, index) => {
                galleryImages.push({
                    src: img.src,
                    title: img.title || img.alt
                });
                if (img.src === imageSrc) {
                    currentIndex = index;
                }
            });
            
            document.getElementById('galleryImage').src = imageSrc;
            document.getElementById('galleryCaption').textContent = title;
            document.getElementById('galleryModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function closeGallery() {
            document.getElementById('galleryModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        function nextImage() {
            currentIndex = (currentIndex + 1) % galleryImages.length;
            updateGalleryImage();
        }
        
        function prevImage() {
            currentIndex = (currentIndex - 1 + galleryImages.length) % galleryImages.length;
            updateGalleryImage();
        }
        
        function updateGalleryImage() {
            document.getElementById('galleryImage').src = galleryImages[currentIndex].src;
            document.getElementById('galleryCaption').textContent = galleryImages[currentIndex].title;
        }
        
        // Close on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeGallery();
            if (e.key === 'ArrowRight') nextImage();
            if (e.key === 'ArrowLeft') prevImage();
        });
        
        // Close on background click
        document.getElementById('galleryModal').addEventListener('click', function(e) {
            if (e.target === this) closeGallery();
        });
    </script>
    
    <script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
