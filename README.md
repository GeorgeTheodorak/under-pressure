# Under Pressure — Laravel + Twig

Ιστότοπος γυμναστηρίου (Krav Maga, Αθήνα) με **Laravel 12**, **PHP 8.4**, πρότυπα **Twig** (`rcrowe/twigbridge`) και **Docker** (nginx + PHP-FPM).

## Μόνο Docker (χωρίς τοπικό PHP / Composer)

Χρειάζεσαι μόνο **Docker** (Desktop ή engine). Καμία εγκατάσταση PHP ή Composer στο host.

### Πρώτη εγκατάσταση

```bash
cd under-pressure
make setup
```

Ή χειροκίνητα:

```bash
cp .env.example .env
docker compose build
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose up -d
```

Άνοιγμα: **http://localhost:8080** (ή η τιμή του `APP_PORT` στο `.env`).

### Βολικό wrapper `./dc`

Από τον ριζικό φάκελο του project:

```bash
./dc up -d
./dc composer install
./dc artisan route:list
./dc shell
./dc logs -f
```

Ό,τι άλλο περνάει κατευθείαν στο `docker compose` (π.χ. `./dc down`).

### Αλλαγές στα αρχεία και «εικόνες»

Ο κώδικας είναι **bind mount** στο container (`.: /var/www/html`):

- Όταν επεξεργάζεσαι αρχεία στο IDE (Twig, PHP, CSS, κ.λπ.), η αλλαγή είναι **αμέσως** ορατή στο container — **δεν** χρειάζεται `docker compose build` ούτε restart για απλές αλλαγές κώδικα.
- Το `vendor/` ενημερώνεται στο δίσκο του host όταν τρέχεις `./dc composer update` ή `make install` — πάλι χωρίς rebuild εικόνας.

**Rebuild εικόνας** (`make rebuild` ή `docker compose build`) χρειάζεται **μόνο** όταν αλλάζεις το **`docker/php/Dockerfile`** (νέα PHP extension, άλλη έκδοση PHP, κ.λπ.).

### Χρήσιμα

| Εντολή | Τι κάνει |
|--------|----------|
| `make up` / `make down` | Εκκίνηση / σταμάτημα |
| `make install` | `composer install` στο container |
| `make rebuild` | Ξανά build εικόνας PHP + restart containers |
| `make fix-perms` | Αν χρειάζεται, δικαιώματα σε `storage/` και `bootstrap/cache/` |
| `make shell` | Κέλυφος μέσα στο `app` container |

Αν εμφανιστούν σφάλματα εγγραφής σε `storage/`:

```bash
make fix-perms
```

### HTTP 500 — «No application encryption key»

Αν το `APP_KEY` στο `.env` είναι άδειο, τρέξε (μία φορά):

```bash
./dc artisan key:generate --force
```

Μετά refresh τη σελίδα. Η εικόνα Docker τώρα τρέχει entrypoint που δημιουργεί κλειδί αυτόματα αν λείπει — μετά από αλλαγή Dockerfile κάνε `make rebuild` ή `docker compose build app && docker compose up -d`.

## Δομή

| Διαδρομή | Περιγραφή |
|----------|-----------|
| `resources/views/**/*.twig` | Twig layouts & σελίδες |
| `public/css`, `public/js` | Στατικά assets |
| `routes/web.php` | Δρομολόγηση |
| `docker-compose.yml` | nginx + `app` (PHP-FPM 8.4) |
| `dc`, `Makefile` | Wrappers μόνο για Docker |

## Μεταβλητές περιβάλλοντος (site)

- `SITE_CONTACT_EMAIL` — email επικοινωνίας  
- `SITE_PHONE_DISPLAY` — εμφανιζόμενο τηλέφωνο  
- `SITE_PHONE_TEL` — `tel:` link (χωρίς κενά)  
- `SITE_SHOW_KRAV_HISTORY` — `true` για να εμφανίζεται ξανά το τμήμα **Ιστορία** στη σελίδα Krav Maga (προεπιλογή κλειστό)  
- `APP_PORT` — θύρα host για το nginx (προεπιλογή 8080)

### Σημειώσεις περιεχομένου (ιστότοπος)

- **Για εμάς:** kicker «Γνώρισε τον ρυθμό μας», CTA από την αρχική με το ίδιο μήνυμα.  
- **Πρόγραμμα / αρχική:** οι παλιές ετικέτες «functional / combat fitness» ενοποιούνται ως **Strength & Conditioning** (δύο υποτμήματα προγράμματος με Χρήστο / Παναγιώτη).  
- **IKMF & StrongFirst:** εκτεταμένο κείμενο στην ενότητα πιστοποιήσεων της σελίδας «Για εμάς».

## Πίνακας διαχείρισης (`/admin`)

Μόνο **διαχειριστές** (`role: admin`) συνδέονται στο `/admin/login`.

Μετά migrations + seed:

```bash
./dc artisan migrate --force
./dc artisan db:seed --force
```

Προεπιλεγμένος λογαριασμός (άλλαξέ τον στο `.env` πριν το production):

- **URL σύνδεσης:** `/admin/login`
- **Email:** τιμή `ADMIN_EMAIL` (προεπιλογή `admin@under-pressure.local`)
- **Κωδικός:** τιμή `ADMIN_PASSWORD` (προεπιλογή `changeme`)

Από τον πίνακα μπορείς να δημιουργείς νέους **Διαχειριστές** και **Σπουδαστές** (λίστα στο `/admin/users`, νέος στο `/admin/users/create`).

**Μηνιαίες συνδρομές:** από τη λίστα χρηστών άνοιξε **Μηνιαία** — για κάθε μήνα καταχωρείς αν έχει **πληρώσει** και το **ποσό (€)**. Η ίδια μήνας/έτος ενημερώνεται αν την καταχωρήσεις ξανά.

## Μαθητές — σύνδεση, QR, σερί

- **Σύνδεση μαθητή:** `/login` (και **εγγραφή** στο `/register` αν `STUDENT_REGISTRATION_ENABLED=true` στο `.env`).
- **Προφίλ / σερί / πόντοι:** `/me` μετά τη σύνδεση.
- **QR παρουσίας:** στο `/admin` → **QR παρουσιών** δημιουργείς κωδικό, εκτυπώνεις το QR (ή μοιράζεις το URL). Το link ανοίγει σελίδα επιβεβαίωσης (`/attendance/check-in/{token}`).
- **Γεωγραφία (υποχρεωτικό):** όρισε στο `.env` το **`GYM_LATITUDE`**, **`GYM_LONGITUDE`** (WGS84, π.χ. από Google Maps) και προαιρετικά **`GYM_RADIUS_METERS`** (προεπιλογή 150). Ο μαθητής επιτρέπει την τοποθεσία στον browser· ο server ελέγχει ότι η συντεταγμένη είναι εντός ακτίνας. Χωρίς τιμές lat/lng **δεν** ολοκληρώνεται check-in (εμφανίζεται μήνυμα ρύθμισης).
- Ο μαθητής **σαρώνει** το QR — αν δεν είναι συνδεδεμένος, redirect στη σύνδεση και μετά στην ίδια σελίδα. Μετά την επιτυχή επιβεβαίωση τοποθεσίας καταγράφεται **μία παρουσία ανά ημερολογιακή ημέρα**. Συνεχόμενες μέρες αυξάνουν το **σερί**· **πόντοι** από `config/attendance.php`.

Μετά το seed δημιουργείται ένας ενδεικτικός κωδικός QR («Κύριο γυμναστήριο») μόνο αν δεν υπάρχει ήδη κωδικός.

### Κατάταξη & gamification

- **Δημόσια:** `/leaderboard` — καρτέλες για πόντους, καλύτερο/τρέχον σερί, παρουσίες **μήνα** και **εβδομάδας** (Δευτέρα–Κυριακή). Προεπισκόπηση ονομάτων με **μάσκα** (πρώτο όνομα + αρχικό) — για πλήρη ονόματα στο site όρισε `LEADERBOARD_FULL_NAMES=true`.
- **Διαχειριστές:** `/admin/leaderboard` — ίδιες λίστες με **όνομα + email**.
- Στο **`/me`** εμφανίζονται **βαθμίδα** (από πόντους), **θέση** σε κάθε μέτρηση, και **σήματα** (badges) από `config/leaderboard.php`.

### Χαρακτήρας (cartoon avatar)

- **`/me/character`** — δημιουργία **cartoon** χαρακτήρα (φύλο, χτένισμα, χρώματα δέρματος/μαλλιών/μπλούζας από προκαθορισμένα swatches). Η **προεπισκόπηση** ενημερώνεται live.
- **Επίπεδο & XP:** το XP είναι το ίδιο με τους **πόντους παρουσίας** (`attendance_points`). Η σκάλα επιπέδων ορίζεται σε **μονάδες παρουσίας** (`level_visit_increments`: L2 +1, L3 +2, L4 +4, L5 +5, μετά `level_visit_increment_default` ανά επίπεδο)· κάθε μονάδα = `visit_xp_unit` XP (προεπιλογή ίδιο με `attendance.points_per_check_in`). Ρυθμίσεις στο `config/character.php`.

## Legacy

Ο φάκελος `legacy/` κρατά παλιό HTML μόνο ως αναφορά.
