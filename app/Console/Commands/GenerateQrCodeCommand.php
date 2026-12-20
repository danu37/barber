<?php

namespace App\Console\Commands;

use App\Models\BarbershopSetting;
use App\Services\QueueService;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Console\Command;

class GenerateQrCodeCommand extends Command
{
    protected $signature = 'barber:qrcode
                            {--url= : Base URL override (defaults to APP_URL)}
                            {--regenerate : Regenerate a brand-new UUID qr_token before creating files}';

    protected $description = 'Generate ready-to-print SVG and PNG QR Code files for customer queue registration';

    public function handle(QueueService $queueService): int
    {
        $setting = BarbershopSetting::current();

        if (! $setting) {
            $this->error('Data barbershop_settings belum tersedia. Jalankan php artisan db:seed terlebih dahulu.');

            return self::FAILURE;
        }

        if ($this->option('regenerate')) {
            $setting = $queueService->regenerateQrToken($setting);
            $this->warn("Token QR Code baru berhasil dibuat: {$setting->qr_token}");
        }

        $baseOverride = $this->option('url');
        $targetUrl = is_string($baseOverride) && trim($baseOverride) !== ''
            ? rtrim(trim($baseOverride), '/').'/register/'.$setting->qr_token
            : $setting->registrationUrl();

        $outputDir = storage_path('app/qrcodes');
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        // 1. Save SVG QR Code (kept outside public/ so it cannot be fetched over HTTP)
        $svgPath = $outputDir.DIRECTORY_SEPARATOR.'qrcode-kuproycut.svg';
        $svgContent = (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
            ->size(600)
            ->margin(2)
            ->color(20, 69, 47)
            ->generate($targetUrl);
        file_put_contents($svgPath, $svgContent);

        // 2. Save high-resolution PNG QR Code using BaconQrCode Matrix + PHP GD (no imagick needed)
        $pngPath = $outputDir.DIRECTORY_SEPARATOR.'qrcode-kuproycut.png';
        $this->renderPngWithGd($targetUrl, $pngPath, 900, 4);

        $this->info('QR Code berhasil dibuat!');
        $this->line("Toko             : {$setting->shop_name}");
        $this->line("QR Token (UUID)  : {$setting->qr_token}");
        $this->line("URL Pendaftaran  : {$targetUrl}");
        $this->line("File SVG         : {$svgPath}");
        $this->line("File PNG         : {$pngPath}");

        return self::SUCCESS;
    }

    private function renderPngWithGd(string $content, string $outputPath, int $canvasSize = 900, int $quietZoneModules = 4): void
    {
        $qrCode = Encoder::encode($content, ErrorCorrectionLevel::M(), 'UTF-8');
        $matrix = $qrCode->getMatrix();
        $matrixWidth = $matrix->getWidth();
        $totalModules = $matrixWidth + ($quietZoneModules * 2);

        $scale = max(4, intdiv($canvasSize, $totalModules));
        $finalSize = $totalModules * $scale;

        $image = imagecreatetruecolor($finalSize, $finalSize);
        $white = imagecolorallocate($image, 255, 255, 255);
        $forestGreen = imagecolorallocate($image, 20, 69, 47); // #14452F

        imagefilledrectangle($image, 0, 0, $finalSize - 1, $finalSize - 1, $white);

        for ($y = 0; $y < $matrix->getHeight(); $y++) {
            for ($x = 0; $x < $matrixWidth; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $px = ($x + $quietZoneModules) * $scale;
                    $py = ($y + $quietZoneModules) * $scale;
                    imagefilledrectangle($image, $px, $py, $px + $scale - 1, $py + $scale - 1, $forestGreen);
                }
            }
        }

        imagepng($image, $outputPath, 9);
        imagedestroy($image);
    }
}
