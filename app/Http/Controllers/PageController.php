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
            'meta_description' => 'Under Pressure — Krav Maga, λειτουργική προπόνηση και combat fitness στην Αθήνα. Μωραϊτίνη 29.',
            'trainers' => config('trainers', []),
        ]);
    }

    public function programs(): View
    {
        return view('programs', [
            'page' => 'programs',
            'title' => 'Πρόγραμμα — Under Pressure',
            'meta_description' => 'Πρόγραμμα μαθημάτων Krav Maga, Strength & Conditioning, Functional Training και Yoga στο Under Pressure.',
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
            'meta_description' => 'Τι είναι το Krav Maga — αυτοάμυνα, ιστορία Imi Lichtenfeld, οφέλη για ενήλικες και παιδιά. Under Pressure, Αθήνα.',
        ]);
    }
}
