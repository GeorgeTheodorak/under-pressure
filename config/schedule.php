<?php

/**
 * Ωρολόγιο μαθημάτων — μία γραμμή ανά ώρα & τμήμα για σαφή εμφάνιση στο /programs.
 *
 * @return list<array{
 *   title: string,
 *   lead?: string,
 *   meta?: list<string>,
 *   subsections?: list<array{heading: string, meta?: list<string>, days: list<array{day: string, slots: list<array{time: string, label: string}>}>}>,
 *   days?: list<array{day: string, slots: list<array{time: string, label: string}>}>
 * }>
 */
return [
    [
        'title' => 'Krav Maga',
        'days' => [
            [
                'day' => 'Δευτέρα',
                'slots' => [
                    ['time' => '20:00 – 21:00', 'label' => 'Ενήλικες'],
                    ['time' => '21:00 – 22:00', 'label' => 'Ενήλικες'],
                ],
            ],
            [
                'day' => 'Τρίτη',
                'slots' => [
                    ['time' => '09:00 – 10:00', 'label' => 'Ενήλικες'],
                    ['time' => '18:00 – 19:00', 'label' => 'Krav Kids'],
                    ['time' => '20:00 – 21:00', 'label' => 'Ενήλικες'],
                    ['time' => '21:00 – 22:00', 'label' => 'Ενήλικες'],
                ],
            ],
            [
                'day' => 'Τετάρτη',
                'slots' => [
                    ['time' => '20:00 – 21:00', 'label' => 'Ενήλικες'],
                    ['time' => '21:00 – 22:00', 'label' => 'Ενήλικες'],
                ],
            ],
            [
                'day' => 'Πέμπτη',
                'slots' => [
                    ['time' => '09:00 – 10:00', 'label' => 'Ενήλικες'],
                    ['time' => '18:00 – 19:00', 'label' => 'Krav Kids'],
                    ['time' => '20:00 – 21:00', 'label' => 'Ενήλικες'],
                    ['time' => '21:00 – 22:00', 'label' => 'Ενήλικες'],
                ],
            ],
            [
                'day' => 'Παρασκευή',
                'slots' => [
                    ['time' => '09:00 – 10:00', 'label' => 'Ενήλικες'],
                    ['time' => '18:00 – 19:00', 'label' => 'Krav Kids'],
                    ['time' => '20:00 – 21:00', 'label' => 'Ενήλικες'],
                    ['time' => '21:00 – 22:00', 'label' => 'Ενήλικες'],
                ],
            ],
            [
                'day' => 'Σάββατο',
                'slots' => [
                    ['time' => '12:00 – 13:00', 'label' => 'Fight club'],
                ],
            ],
        ],
    ],
    [
        'title' => 'Strength & Conditioning',
        'lead' => 'Δύο τμήματα, ίδια φιλοσοφία: ενδυνάμωση, αντοχή και τεχνική ποιότητα.',
        'subsections' => [
            [
                'heading' => 'Με Χρήστο Βενετόπουλο',
                'meta' => ['Διάρκεια: 1 ώρα'],
                'days' => [
                    ['day' => 'Δευτέρα', 'slots' => [
                        ['time' => '10:00 – 11:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '19:00 – 20:00', 'label' => 'Strength & Conditioning'],
                    ]],
                    ['day' => 'Τρίτη', 'slots' => [
                        ['time' => '10:00 – 11:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '20:00 – 21:00', 'label' => 'Strength & Conditioning'],
                    ]],
                    ['day' => 'Τετάρτη', 'slots' => [
                        ['time' => '19:00 – 20:00', 'label' => 'Strength & Conditioning'],
                    ]],
                    ['day' => 'Πέμπτη', 'slots' => [
                        ['time' => '19:00 – 20:00', 'label' => 'Strength & Conditioning'],
                    ]],
                    ['day' => 'Παρασκευή', 'slots' => [
                        ['time' => '19:00 – 20:00', 'label' => 'Strength & Conditioning'],
                    ]],
                    ['day' => 'Σάββατο', 'slots' => [
                        ['time' => '11:00 – 12:00', 'label' => 'Strength & Conditioning'],
                    ]],
                ],
            ],
            [
                'heading' => 'Με Παναγιώτη Μπουγιούρη',
                'meta' => ['Διάρκεια: 1 ώρα'],
                'days' => [
                    ['day' => 'Δευτέρα', 'slots' => [
                        ['time' => '10:00 – 11:00', 'label' => 'Strength & Conditioning'],
                    ]],
                    ['day' => 'Τρίτη', 'slots' => [
                        ['time' => '10:00 – 11:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '18:00 – 19:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '19:00 – 20:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '20:00 – 21:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '21:00 – 22:00', 'label' => 'Strength & Conditioning'],
                    ]],
                    ['day' => 'Τετάρτη', 'slots' => [
                        ['time' => '10:00 – 11:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '18:00 – 19:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '19:00 – 20:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '20:00 – 21:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '21:00 – 22:00', 'label' => 'Strength & Conditioning'],
                    ]],
                    ['day' => 'Πέμπτη', 'slots' => [
                        ['time' => '10:00 – 11:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '18:00 – 19:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '19:00 – 20:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '20:00 – 21:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '21:00 – 22:00', 'label' => 'Strength & Conditioning'],
                    ]],
                    ['day' => 'Παρασκευή', 'slots' => [
                        ['time' => '10:00 – 11:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '18:00 – 19:00', 'label' => 'Strength & Conditioning'],
                        ['time' => '19:00 – 20:00', 'label' => 'Strength & Conditioning'],
                    ]],
                    ['day' => 'Σάββατο', 'slots' => [
                        ['time' => '12:00 – 13:00', 'label' => 'Strength & Conditioning'],
                    ]],
                ],
            ],
        ],
    ],
    [
        'title' => 'Vinyasa yoga',
        'meta' => ['Διάρκεια: 1 ώρα', 'Εκπαιδεύτρια: Ουρανία Λεγάτου'],
        'days' => [
            ['day' => 'Δευτέρα', 'slots' => [['time' => '18:00 – 19:00', 'label' => 'Vinyasa yoga']]],
            ['day' => 'Τρίτη', 'slots' => [['time' => '17:00 – 18:00', 'label' => 'Vinyasa yoga']]],
            ['day' => 'Τετάρτη', 'slots' => [['time' => '09:00 – 10:00', 'label' => 'Vinyasa yoga']]],
            ['day' => 'Πέμπτη', 'slots' => [['time' => '17:00 – 18:00', 'label' => 'Vinyasa yoga']]],
            ['day' => 'Παρασκευή', 'slots' => [['time' => '11:00 – 12:00', 'label' => 'Vinyasa yoga']]],
            ['day' => 'Σάββατο', 'slots' => [['time' => '10:00 – 11:00', 'label' => 'Vinyasa yoga']]],
        ],
    ],
];
