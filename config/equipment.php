<?php

/**
 * Εξοπλισμός μαγαζιού — slot: weapon | armor | head
 * level_bonus: προστίθεται στο «επίπεδο μάχης» (dungeon), με συνολικό όριο.
 */
return [

    'max_level_bonus_from_gear' => 8,

    'items' => [
        [
            'id' => 'wraps_cotton',
            'name' => 'Επιδέσμοι βαμβακεροί',
            'slot' => 'weapon',
            'price' => 40,
            'level_bonus' => 1,
            'blurb' => 'Για shadow boxing, όχι για Munchkin.',
        ],
        [
            'id' => 'kb_light',
            'name' => 'Kettlebell «Δευτέρα»',
            'slot' => 'weapon',
            'price' => 120,
            'level_bonus' => 2,
            'blurb' => '8 kg αγάπης.',
        ],
        [
            'id' => 'foam_sword',
            'name' => 'Σπαθί από αφρώδες',
            'slot' => 'weapon',
            'price' => 200,
            'level_bonus' => 3,
            'blurb' => '+10 εναντίον φανταστικών δράκων.',
        ],
        [
            'id' => 'tankard_metal',
            'name' => 'Κανάτα «Υδάτωση»',
            'slot' => 'weapon',
            'price' => 350,
            'level_bonus' => 4,
            'blurb' => 'Ρίχνεις νερό στον εχθρό — ψυχολογική ζημιά.',
        ],
        [
            'id' => 'shirt_gym',
            'name' => 'Μπλουζάκι γυμναστηρίου',
            'slot' => 'armor',
            'price' => 35,
            'level_bonus' => 1,
            'blurb' => 'Λογότυπο Under Pressure.',
        ],
        [
            'id' => 'vest_weight',
            'name' => 'Γιλέκο με βάρη',
            'slot' => 'armor',
            'price' => 150,
            'level_bonus' => 2,
            'blurb' => 'Βαραίνει το κουίζ.',
        ],
        [
            'id' => 'hoodie_zip',
            'name' => 'Φούτερ με φερμουάρ',
            'slot' => 'armor',
            'price' => 280,
            'level_bonus' => 3,
            'blurb' => 'Κουκούλα = +1 μυστικότητα.',
        ],
        [
            'id' => 'coat_bathrobe',
            'name' => 'Μπουρνούζι πρωταθλητή',
            'slot' => 'armor',
            'price' => 420,
            'level_bonus' => 4,
            'blurb' => 'Άριστο για post-workout flex.',
        ],
        [
            'id' => 'band_basic',
            'name' => 'Κορδέλα μαλλιών',
            'slot' => 'head',
            'price' => 25,
            'level_bonus' => 1,
            'blurb' => 'Κρατάει τα bangs εκτός ματιών.',
        ],
        [
            'id' => 'cap_flat',
            'name' => 'Καπέλο jockey',
            'slot' => 'head',
            'price' => 90,
            'level_bonus' => 2,
            'blurb' => 'Κρύβει το bad hair day.',
        ],
        [
            'id' => 'headband_sweat',
            'name' => 'Κορδέλα ιδρώτα',
            'slot' => 'head',
            'price' => 180,
            'level_bonus' => 3,
            'blurb' => 'Σαν τον αγαπημένο σου 80s ταινίας.',
        ],
        [
            'id' => 'crown_foam',
            'name' => 'Στέμμα από αφρώδες',
            'slot' => 'head',
            'price' => 300,
            'level_bonus' => 4,
            'blurb' => 'Είσαι ο/η βασιλιάς/βασίλισσα του PR.',
        ],
    ],
];
