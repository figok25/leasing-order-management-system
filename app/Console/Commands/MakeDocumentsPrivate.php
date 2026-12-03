<?php

namespace App\Console\Commands;

use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MakeDocumentsPrivate extends Command
{
    protected $signature = 'documents:make-private {--dry-run : Hanya tampilkan yang akan dipindah}';

    protected $description = 'Pindahkan dokumen order (KTP, NPWP, dll.) dari disk publik ke disk privat.';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $dry = (bool) $this->option('dry-run');
        $moved = $already = $missing = 0;

        Document::query()->orderBy('id')->each(function (Document $doc) use ($public, $private, $dry, &$moved, &$already, &$missing) {
            $path = $doc->file_path;

            if ($private->exists($path)) {
                $already++;
                // Salinan publik yang tersisa (mis. pemindahan terputus) tetap harus dihapus.
                if ($public->exists($path) && ! $dry) {
                    $public->delete($path);
                }

                return;
            }

            if (! $public->exists($path)) {
                $missing++;
                $this->warn("File hilang: #{$doc->id} {$path}");

                return;
            }

            $this->line(($dry ? '[dry-run] ' : '').'pindah: '.$path);

            if (! $dry) {
                $private->writeStream($path, $public->readStream($path));
                $public->delete($path);
            }

            $moved++;
        });

        $this->info(($dry ? 'Akan dipindah' : 'Dipindah')." {$moved}, sudah privat {$already}, file hilang {$missing}.");

        return self::SUCCESS;
    }
}
