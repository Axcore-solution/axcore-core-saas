<?php

namespace Axcore\CoreSaas\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/** Downloads the latest free DB-IP "IP to Country Lite" database into storage/app/geo (monthly). */
class GeoUpdate extends Command
{
    protected $signature = 'core:geo-update';

    protected $description = 'Refresh the IP-to-country database used for country-based currency';

    public function handle(): int
    {
        foreach ([now(), now()->subMonth()] as $month) {
            $url = 'https://download.db-ip.com/free/dbip-country-lite-'.$month->format('Y-m').'.mmdb.gz';
            $res = Http::timeout(120)->get($url);
            if (! $res->successful()) {
                continue;
            }
            $raw = @gzdecode($res->body());
            if ($raw === false || strlen($raw) < 1_000_000 || ! str_contains($raw, 'DBIP-Country-Lite')) {
                continue;
            }
            $dir = storage_path('app/geo');
            File::ensureDirectoryExists($dir);
            $tmp = $dir.'/.download.mmdb';
            File::put($tmp, $raw);
            File::move($tmp, $dir.'/dbip-country-lite.mmdb');
            $this->info('Updated from '.$url);

            return self::SUCCESS;
        }
        $this->warn('Could not download a new database; keeping the current one.');

        return self::FAILURE;
    }
}
