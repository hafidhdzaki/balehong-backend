<?php

namespace App\Console\Commands;

use App\Models\Kamar;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Memulihkan data gambar kamar yang tidak konsisten (mis. akibat bug hapus-gambar-terakhir
 * versi lama): memastikan kamar yang punya gambar selalu punya tepat satu sampul, dan
 * kolom kamar.gambar menunjuk ke sampul itu. Kamar yang file sampulnya hilang dari disk
 * hanya dilaporkan (file tidak bisa dipulihkan; admin harus mengunggah gambar baru).
 */
class RepairKamarCovers extends Command
{
    protected $signature = 'kamar:repair-covers {--dry-run : Hanya tampilkan perubahan, jangan menyimpan}';

    protected $description = 'Pulihkan sampul kamar yang tidak konsisten dan laporkan kamar dengan file gambar hilang';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $disk = Storage::disk('public');
        $fixed = 0;
        $missing = [];

        Kamar::with('gambarKamar')->orderBy('id')->each(function (Kamar $kamar) use ($dryRun, $disk, &$fixed, &$missing) {
            $images = $kamar->gambarKamar->sortBy('urutan')->values();

            if ($images->isNotEmpty()) {
                $covers = $images->where('is_cover', true)->values();
                $cover = $covers->first()
                    ?? $images->firstWhere('path', $kamar->gambar)
                    ?? $images->first();

                $needsFix = $covers->count() !== 1
                    || $covers->first()?->id !== $cover->id
                    || $kamar->gambar !== $cover->path;

                if ($needsFix) {
                    $fixed++;
                    $this->line("Kamar #{$kamar->id} ({$kamar->nama_kamar}): sampul diset ke gambar #{$cover->id}");

                    if (! $dryRun) {
                        $kamar->gambarKamar()->where('id', '!=', $cover->id)->update(['is_cover' => false]);
                        $cover->update(['is_cover' => true]);
                        $kamar->update(['gambar' => $cover->path]);
                    }
                }

                if (! $disk->exists($cover->path)) {
                    $missing[] = "Kamar #{$kamar->id} ({$kamar->nama_kamar}): file sampul {$cover->path} tidak ada di disk";
                }

                return;
            }

            if ($kamar->gambar && ! $disk->exists($kamar->gambar)) {
                $missing[] = "Kamar #{$kamar->id} ({$kamar->nama_kamar}): tanpa baris gambar dan file {$kamar->gambar} tidak ada di disk";
            }
        });

        $this->info(($dryRun ? '[dry-run] ' : '')."Sampul diperbaiki: {$fixed}");

        foreach ($missing as $line) {
            $this->warn($line.' -> unggah gambar baru lewat panel admin.');
        }

        if ($missing === []) {
            $this->info('Tidak ada kamar dengan file gambar yang hilang.');
        }

        return self::SUCCESS;
    }
}
