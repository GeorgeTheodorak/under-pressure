<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('home', [
            'page' => 'home',
            'title' => 'Under Pressure — Krav Maga & Fitness | Αθήνα',
            'meta_description' => 'Under Pressure — Krav Maga και Strength & Conditioning στην Αθήνα. Μωραϊτίνη 29.',
            'trainers' => config('trainers', []),
        ]);
    }

    public function programs(): View
    {
        return view('programs', [
            'page' => 'programs',
            'title' => 'Πρόγραμμα — Under Pressure',
            'meta_description' => 'Πρόγραμμα μαθημάτων Krav Maga, Strength & Conditioning και Yoga στο Under Pressure.',
            'schedule_programs' => config('schedule', []),
        ]);
    }

    public function about(): View
    {
        return view('about', [
            'page' => 'about',
            'title' => 'Για εμάς — Under Pressure',
            'meta_description' => 'Ποιοι είμαστε — Under Pressure: Krav Maga και fitness στην καρδιά της Αθήνας.',
            'trainers' => config('trainers', []),
        ]);
    }

    public function contact(): View
    {
        return view('contact', [
            'page' => 'contact',
            'title' => 'Επικοινωνία — Under Pressure',
            'meta_description' => 'Επικοινωνήστε με το Under Pressure — τηλέφωνο και μήνυμα.',
            'contact_email' => config('site.contact_email'),
        ]);
    }

    public function kravMaga(): View
    {
        return view('krav_maga', [
            'page' => 'krav-maga',
            'title' => 'Krav Maga — Under Pressure',
            'meta_description' => 'Τι είναι το Krav Maga — αυτοάμυνα και οφέλη για ενήλικες και παιδιά. Under Pressure, Αθήνα.',
            'show_krav_history' => (bool) config('site.show_krav_history', false),
        ]);
    }

    public function gallery(): View
    {
        $gallery = config('gallery', []);

        return view('gallery', [
            'page' => 'gallery',
            'title' => 'Στιγμές από το σχολείο — Under Pressure',
            'meta_description' => 'Φωτογραφίες και βίντεο από προπονήσεις και τη ζωή στο Under Pressure — Krav Maga και fitness στην Αθήνα.',
            'gallery_intro' => is_string($gallery['intro'] ?? null) ? $gallery['intro'] : '',
            'gallery_photos' => self::normalizeGalleryPhotos($gallery['photos'] ?? []),
            'gallery_videos' => self::normalizeGalleryVideos($gallery['videos'] ?? []),
        ]);
    }

    /**
     * @param  mixed  $photos
     * @return list<array{src: string, alt: string, caption: ?string}>
     */
    private static function normalizeGalleryPhotos($photos): array
    {
        if (! is_array($photos)) {
            return [];
        }

        $out = [];
        foreach ($photos as $p) {
            if (! is_array($p)) {
                continue;
            }
            $src = (string) ($p['src'] ?? '');
            $alt = (string) ($p['alt'] ?? '');
            if ($src === '' || str_contains($src, '..') || str_starts_with($src, '//')) {
                continue;
            }
            $caption = isset($p['caption']) ? trim((string) $p['caption']) : '';
            $out[] = [
                'src' => $src,
                'alt' => $alt,
                'caption' => $caption !== '' ? $caption : null,
            ];
        }

        return $out;
    }

    /**
     * @param  mixed  $videos
     * @return list<array{title: string, caption: ?string, embed_src: string}>
     */
    private static function normalizeGalleryVideos($videos): array
    {
        if (! is_array($videos)) {
            return [];
        }

        $out = [];
        foreach ($videos as $v) {
            if (! is_array($v)) {
                continue;
            }
            $title = trim((string) ($v['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $embedSrc = null;
            $yt = $v['youtube_id'] ?? null;
            if (is_string($yt) && $yt !== '') {
                $id = preg_replace('/[^a-zA-Z0-9_-]/', '', $yt);
                if (strlen($id) >= 6) {
                    $embedSrc = 'https://www.youtube-nocookie.com/embed/'.$id;
                }
            }
            if ($embedSrc === null) {
                $url = $v['embed_url'] ?? null;
                if (is_string($url) && preg_match('#^https://[^\\s]+$#', $url)) {
                    $embedSrc = $url;
                }
            }
            if ($embedSrc === null) {
                continue;
            }
            $caption = isset($v['caption']) ? trim((string) $v['caption']) : '';
            $out[] = [
                'title' => $title,
                'caption' => $caption !== '' ? $caption : null,
                'embed_src' => $embedSrc,
            ];
        }

        return $out;
    }
}
