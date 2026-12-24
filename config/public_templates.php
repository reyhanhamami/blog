<?php

use App\Support\PublicTemplate;

/*
 * Allowlist of public website templates. Only code reviewed here can be rendered:
 * neither requests nor database values may supply a view path.
 * See docs/public-template-manager.md before adding an entry.
 */
return [
    'templates' => [
        'classic' => PublicTemplate::CLASSIC,

        'corporate-modern' => [
            'name' => 'Corporate Modern',
            'description' => 'Tampilan perusahaan yang bersih: hero dua kolom, berita terkini, agenda, profil organisasi, dan footer multi-kolom.',
            'version' => '1.1.0',
            'enabled' => true,
            'thumbnail' => 'images/templates/corporate-modern.webp',
            'views' => 'public.templates.corporate-modern',
            'body_class' => 'template-corporate-modern',
            'font' => 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400..800&display=swap',
            'assets' => ['resources/css/public.css', 'resources/css/templates/corporate-modern.css', 'resources/js/public.js'],
            // "parent": tonal variants follow the chosen color exactly, so any palette stays coherent.
            'shades' => 'parent',
            'palette' => [
                'primary' => '#00795b', 'primary-hover' => '#00664d', 'secondary' => '#005c45', 'on-secondary' => '#ffffff', 'accent' => '#00795b',
                'background' => '#ffffff', 'surface' => '#ffffff', 'surface-alt' => '#ecfdf5', 'border' => '#e2e8f0', 'input-border' => '#7c8b9d', 'focus' => '#00795b',
                'heading' => '#111827', 'text' => '#374151', 'text-muted' => '#64748b', 'link' => '#00795b', 'link-hover' => '#00664d', 'eyebrow' => '#00795b',
                'header-bg' => '#ffffff', 'header-text' => '#111827',
                'footer-bg' => '#ffffff', 'footer-text' => '#374151', 'footer-cta-bg' => '#00664d', 'footer-cta-text' => '#ffffff', 'footer-cta-accent' => '#a7f3d0',
                'button-bg' => '#00795b', 'button-text' => '#ffffff',
            ],
            // Default header buttons. Without a url the site contact address is used.
            'header_cta' => ['primary' => ['visible' => true, 'label' => 'Hubungi Kami', 'style' => 'outline']],
            // Homepage sections in default order. "locked" sections cannot be hidden or moved.
            'sections' => [
                'hero' => ['visible' => true, 'locked' => true],
                'benefits' => ['visible' => true, 'locked' => true],
                'latest' => ['visible' => true, 'heading' => 'Berita Terkini', 'description' => '', 'cta_label' => 'Lihat semua berita', 'background' => 'plain'],
                'featured' => ['visible' => true, 'heading' => 'Artikel Unggulan', 'description' => '', 'background' => 'plain'],
                'categories' => ['visible' => false, 'heading' => 'Kategori Populer', 'description' => '', 'cta_label' => 'Lihat semua kategori', 'background' => 'plain'],
                'events' => ['visible' => true, 'heading' => 'Agenda Mendatang', 'description' => '', 'background' => 'plain'],
                'about' => ['visible' => true, 'background' => 'plain'],
                'statistics' => ['visible' => true, 'background' => 'plain'],
                'learning' => ['visible' => false, 'heading' => 'Jalur Belajar', 'description' => '', 'cta_label' => 'Lihat semua jalur belajar', 'background' => 'plain'],
                'courses' => ['visible' => false, 'heading' => 'Kelas', 'description' => '', 'cta_label' => 'Lihat semua kelas', 'background' => 'surface'],
                'videos' => ['visible' => false, 'heading' => 'Video', 'description' => '', 'cta_label' => 'Lihat semua video', 'background' => 'plain'],
                'cta' => ['visible' => true, 'background' => 'plain'],
                'newsletter' => ['visible' => true, 'locked_order' => true],
            ],
            'pages' => ['home', 'article', 'listing', 'category', 'tag', 'topic', 'search', 'author', 'learning', 'course', 'video', 'quiz', 'page', 'account', 'auth', 'error'],
        ],
    ],
];
