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

  /*
   * Ανέβασε αρχεία στο public/images/gallery/ και πρόσθεσε γραμμές παρακάτω.
   * Για βίντεο: βάλε το YouTube ID (μετά το v= στο URL) στο youtube_id.
   */
    'photos' => [
        // ['src' => 'images/gallery/krav-adults.jpg', 'alt' => 'Προπόνηση Krav Maga ενηλίκων', 'caption' => 'Ενήλικες'],
        // ['src' => 'images/gallery/krav-kids.jpg', 'alt' => 'Προπόνηση Krav Kids', 'caption' => 'Krav Kids'],
        // ['src' => 'images/gallery/sc-session.jpg', 'alt' => 'Strength & Conditioning', 'caption' => 'S&C'],
    ],

    'videos' => [
        // ['title' => 'Τίτλος βίντεο', 'caption' => 'Προαιρετική περιγραφή', 'youtube_id' => 'xxxxxxxxxxx'],
    ],
];
