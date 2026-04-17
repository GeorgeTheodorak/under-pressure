<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GrantAttendancePointsCommand extends Command
{
    protected $signature = 'attendance:grant
                            {identifier : ID ή email χρήστη}
                            {points? : Πόντοι προς προσθήκη (προεπιλογή: attendance.points_per_check_in)}
                            {--dry-run : Προβολή χωρίς αποθήκευση}
                            {--force : Χωρίς ερώτηση επιβεβαίωσης}';

    protected $description = 'Προσθέτει πόντους παρουσίας (XP) σε χρήστη — χειροκίνητη χορήγηση για δοκιμές ή διορθώσεις';

    public function handle(): int
    {
        $identifier = (string) $this->argument('identifier');
        $defaultPoints = (int) config('attendance.points_per_check_in', 10);
        $pointsArg = $this->argument('points');
        $points = $pointsArg !== null && $pointsArg !== ''
            ? (int) $pointsArg
            : $defaultPoints;

        if ($points < 1 || $points > 1_000_000) {
            $this->error('Οι πόντοι πρέπει να είναι από 1 έως 1.000.000.');

            return self::FAILURE;
        }

        $user = ctype_digit($identifier)
            ? User::query()->find((int) $identifier)
            : User::query()->where('email', $identifier)->first();

        if ($user === null) {
            $this->error('Δεν βρέθηκε χρήστης με αυτό το ID ή email.');

            return self::FAILURE;
        }

        if (! $user->isStudent()) {
            $this->warn('Ο ρόλος του χρήστη δεν είναι «student» (ο πίνακας κατάταξης XP αφορά κυρίως μαθητές).');
            if (! $this->option('force') && ! $this->confirm('Να συνεχιστεί η προσθήκη πόντων;', false)) {
                $this->info('Ακυρώθηκε.');

                return self::SUCCESS;
            }
        }

        $before = (int) $user->attendance_points;
        $after = $before + $points;

        $this->table(
            ['Πεδίο', 'Τιμή'],
            [
                ['ID', (string) $user->getKey()],
                ['Email', $user->email],
                ['Όνομα', $user->name],
                ['Ρόλος', (string) $user->role],
                ['Πόντοι πριν', (string) $before],
                ['Προσθήκη', '+'.$points],
                ['Πόντοι μετά', (string) $after],
            ]
        );

        if ($this->option('dry-run')) {
            $this->comment('Dry run — δεν έγινε αποθήκευση.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Να εφαρμοστεί η αλλαγή στη βάση;', true)) {
            $this->info('Ακυρώθηκε.');

            return self::SUCCESS;
        }

        $user->forceFill(['attendance_points' => $after])->save();

        $this->info("Ο χρήστης έχει πλέον {$after} πόντους παρουσίας (XP).");

        return self::SUCCESS;
    }
}
