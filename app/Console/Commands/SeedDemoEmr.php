<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;


class SeedDemoEmr extends Command
{
    protected $signature = 'demo-emr:seed {--fresh : Truncate and reseed}';
    protected $description = 'Seed demo_emr schema with synthetic data';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->option('fresh')) {
            DB::statement("
                TRUNCATE TABLE
                  demo_emr.visit_symptom,
                  demo_emr.vitals,
                  demo_emr.visit,
                  demo_emr.patient_allergy,
                  demo_emr.patient_history,
                  demo_emr.symptom_master,
                  demo_emr.patient,
                  demo_emr.doctor
                RESTART IDENTITY
                CASCADE
            ");
            $this->info('Truncated demo_emr tables (fresh).');
        }

        $path = database_path('sql/demo_emr_seed.sql');
        if (!File::exists($path)) {
            $this->error("Missing SQL file: {$path}");
            return 1;
        }

        DB::unprepared(File::get($path));
        $this->info('Seed script executed.');
        return 0;
    }
}
