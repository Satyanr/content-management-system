<?php

declare(strict_types=1);

use App\Models\Company;
use App\Models\Device;
use App\Services\MediaIntegrity;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

if (PHP_SAPI !== 'cli' || in_array('--isolated', $argv, true) === false) {
    fwrite(STDERR, "Run with --isolated to use a disposable in-memory database and synthetic media.\n");
    exit(1);
}

$scratch = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cms-device-sweep-'.bin2hex(random_bytes(8));
mkdir($scratch, 0700);
$environment = [
    'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://localhost',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'APP_CONFIG_CACHE' => $scratch.'/config.php', 'APP_ROUTES_CACHE' => $scratch.'/routes.php',
    'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array', 'DEMO_TRUST_PROXY' => '', 'LOG_CHANNEL' => 'null',
];
foreach ($environment as $key => $value) {
    putenv("$key=$value");
    $_ENV[$key] = $_SERVER[$key] = $value;
}

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$console = $app->make(ConsoleKernel::class);
$console->bootstrap();
if (config('database.default') !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
    throw new RuntimeException('Refusing to run outside an in-memory SQLite database.');
}
config(['filesystems.disks.local.root' => $scratch]);
if ($console->call('migrate', ['--force' => true]) !== 0) {
    throw new RuntimeException('Failed to initialize the in-memory schema.');
}

// Synthetic bytes are only served inside the application kernel.
$bytes = str_repeat("CMS media fixture\n", 65536);
$failed = false;
try {
    $company = Company::create(['name' => 'Sweep', 'code' => 'LOAD-SWEEP', 'is_active' => true]);
    Storage::disk('local')->put('sweep.mp4', $bytes);
    $media = $company->mediaAssets()->create(['title' => 'Synthetic', 'original_name' => 'sweep.mp4',
        'file_name' => 'sweep.mp4', 'extension' => 'mp4', 'disk' => 'local', 'path' => 'sweep.mp4',
        'mime_type' => 'video/mp4', 'type' => 'video', 'size' => strlen($bytes), 'is_active' => true]);
    $integrity = $app->make(MediaIntegrity::class);
    $file = $integrity->open($media);
    if ($file === null) {
        throw new RuntimeException('Synthetic file could not be read.');
    }
    fclose($file['handle']);
    if (! $integrity->record($media, $file)) {
        throw new RuntimeException('Checksum fixture could not be recorded.');
    }
    $playlist = $company->playlists()->create(['name' => 'Sweep playlist', 'is_active' => true]);
    $zone = $playlist->pages()->create(['name' => 'Sweep page'])->zones()->create([
        'name' => 'Sweep window', 'width' => 1920, 'height' => 1080,
    ]);
    for ($index = 1; $index <= 10; $index++) {
        $zone->items()->create(['media_asset_id' => $media->id, 'sort_order' => $index, 'duration_seconds' => 10]);
    }
    $tokens = [];
    for ($index = 0; $index < 100; $index++) {
        $device = Device::create(['name' => 'Sweep '.$index, 'company_id' => $company->id, 'platform' => 'windows']);
        $device->forceFill(['status' => 'active', 'primary_playlist_id' => $playlist->id])->save();
        $identifier = bin2hex(random_bytes(16));
        $secret = bin2hex(random_bytes(32));
        $device->credentials()->create(['token_identifier' => $identifier, 'token_hash' => hash('sha256', $secret)]);
        $tokens[] = "dvc_$identifier.$secret";
    }

    $queries = 0;
    DB::listen(function () use (&$queries): void { $queries++; });
    $kernel = $app->make(HttpKernel::class);
    foreach ([10, 25, 50, 100] as $count) {
        $samples = [];
        $errors = 0;
        $queries = 0;
        $start = hrtime(true);
        $cpuStart = getrusage();
        foreach (array_slice($tokens, 0, $count) as $token) {
            $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token, 'HTTP_X_PLAYER_SCHEMA_VERSION' => '2',
                'REMOTE_ADDR' => '127.0.0.1', 'HTTP_ACCEPT' => 'application/json'];
            foreach ([['GET', '/api/device/manifest'], ['HEAD', '/api/device/media/'.$media->id]] as [$method, $uri]) {
                $started = hrtime(true);
                $request = Request::create('http://localhost'.$uri, $method, server: $headers);
                $response = $kernel->handle($request);
                $kernel->terminate($request, $response);
                $samples[] = (hrtime(true) - $started) / 1e6;
                $errors += (int) ($response->getStatusCode() !== 200);
            }
        }
        $seconds = (hrtime(true) - $start) / 1e9;
        $failed = $failed || $errors > 0;
        $cpuEnd = getrusage();
        $usage = fn (array $usage) => ($usage['ru_utime.tv_sec'] ?? 0) + ($usage['ru_utime.tv_usec'] ?? 0) / 1e6
            + ($usage['ru_stime.tv_sec'] ?? 0) + ($usage['ru_stime.tv_usec'] ?? 0) / 1e6;
        sort($samples);
        echo json_encode([
            'devices' => $count, 'requests' => count($samples), 'requests_per_second' => round(count($samples) / $seconds, 2),
            'avg_ms' => round(array_sum($samples) / count($samples), 2),
            'p95_ms' => round($samples[(int) ceil(count($samples) * .95) - 1], 2),
            'errors' => $errors, 'queries' => $queries, 'cpu_seconds' => round($usage($cpuEnd) - $usage($cpuStart), 3),
            'php_peak_mib' => round(memory_get_peak_usage(true) / 1048576, 2),
        ], JSON_THROW_ON_ERROR).PHP_EOL;
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Isolated sweep failed ('.$exception::class.").\n");
    $failed = true;
} finally {
    Storage::disk('local')->delete('sweep.mp4');
    rmdir($scratch);
}
exit($failed ? 1 : 0);
