<?php

/**
 * Στιγμές από το σχολείο — φωτογραφίες και ενσωματωμένα βίντεο.
 *
 * Φωτογραφίες: τοποθέτησε αρχεία κάτω από public/images/gallery/ και πρόσθεσε εδώ εγγραφές.
 * Βίντεο: βάλε το ID από το URL του YouTube (το κομμάτι μετά το v=) στο κλειδί youtube_id.
 * Εναλλακτικά, για Vimeo ή άλλο player, χρησιμοποίησε embed_url (πλήρες URL για iframe src).
 *
 * @return array{
 *   intro?: string,
 *   photos: list<array{src: string, alt: string, caption?: string}>,
 *   videos: list<array{title: string, caption?: string, youtube_id?: string, embed_url?: string}>
 * }
 */
return [
    'intro' => 'Φωτογραφίες και βίντεο από προπονήσεις και δράσεις του σχολείου — για να θυμάσαι τι έζησες στο χαλί ή να δεις το κλίμα πριν έρθεις την πρώτη φορά.',

    'photos' => [
        // Παράδειγμα (ξεσχολίασε τις γραμμές όταν ανέβεις εικόνα):
        // ['src' => 'images/gallery/training-01.jpg', 'alt' => 'Προπόνηση Krav Maga', 'caption' => 'Ενηλίκων τμήμα'],
    ],

    'videos' => [
        // ['title' => 'Τίτλος βίντεο', 'caption' => 'Προαιρετική περιγραφή', 'youtube_id' => 'xxxxxxxxxxx'],
    ],
];
