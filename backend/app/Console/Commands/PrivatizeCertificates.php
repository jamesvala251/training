<?php

namespace App\Console\Commands;

use App\Services\CertificateService;
use Illuminate\Console\Command;

class PrivatizeCertificates extends Command
{
    protected $signature = 'hub:privatize-certificates';

    protected $description = 'Move certificate PDFs from public storage into private storage';

    public function handle(CertificateService $certificates): int
    {
        $moved = $certificates->relocatePublicFiles();
        $this->info($moved.' certificate file(s) moved to private storage.');

        return self::SUCCESS;
    }
}
