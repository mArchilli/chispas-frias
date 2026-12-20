<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Support\CarpetaDeSubidas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Mueve un archivo subido a una carpeta dentro de public/ probando tres
 * estrategias en cascada:
 *   1. move() nativo de Laravel (lo normal),
 *   2. copy() de PHP,
 *   3. copia por streams (fopen + stream_copy_to_stream) leyendo el temporal a mano.
 *
 * Es el mismo mecanismo que usa el alta/edición de imágenes y videos de producto
 * (ver ProductController): en algunos hostings compartidos el move() falla por
 * permisos del tmp o por open_basedir, y hay que degradar a copy manual. Vive
 * acá para que el alta de PDFs de documentos (DocumentController) y cualquier
 * otro upload a public/ guarde con el mismo criterio.
 *
 * La estrategia 3 copia por streams y NUNCA con file_get_contents()/file_put_contents():
 * esas cargan el archivo ENTERO a memoria de una sola vez, y con un video de varios MB
 * eso puede superar el memory_limit de un hosting compartido — un fatal error de PHP
 * (no es un \Throwable: no se puede capturar) que termina en un 500 en blanco, justo el
 * tipo de archivo donde este fallback es más probable que se use. stream_copy_to_stream
 * copia en bloques chicos sin ese riesgo, sea cual sea el memory_limit configurado.
 */
trait StoresPublicUploads
{
    /**
     * Deja $file en $destinoDir/$nombreArchivo (rutas del sistema de archivos,
     * $destinoDir normalmente public_path(...)). Devuelve true si alguna de las
     * estrategias lo logró, false si todas fallaron; el llamador decide si
     * saltea ese archivo o aborta la operación.
     */
    protected function moverArchivoSubidoAPublic(UploadedFile $file, string $destinoDir, string $nombreArchivo): bool
    {
        $destinoDir = rtrim($destinoDir, '/\\');

        $this->protegerCarpeta($destinoDir);

        $tempPath = $file->getRealPath();
        $targetPath = $destinoDir . DIRECTORY_SEPARATOR . $nombreArchivo;

        try {
            // Estrategia 1: move() estándar de Laravel.
            if (method_exists($file, 'move')) {
                $file->move($destinoDir, $nombreArchivo);

                return true;
            }

            // Estrategia 2: copy() de PHP como fallback.
            if ($tempPath && copy($tempPath, $targetPath)) {
                @unlink($tempPath);

                return true;
            }

            Log::error("StoresPublicUploads: no se pudo copiar el archivo a {$targetPath}");

            return false;
        } catch (\Throwable $e) {
            // Estrategia 3: copiar por streams (ver nota de clase sobre por qué nunca
            // file_get_contents/file_put_contents acá).
            try {
                Log::warning('StoresPublicUploads: move() falló, probando método alternativo: ' . $e->getMessage());

                if ($tempPath && $this->copiarPorStream($tempPath, $targetPath)) {
                    @unlink($tempPath);

                    return true;
                }

                Log::error('StoresPublicUploads: el método alternativo tampoco pudo guardar el archivo');

                return false;
            } catch (\Throwable $fallback) {
                Log::error('StoresPublicUploads: todas las estrategias de guardado fallaron: ' . $fallback->getMessage());

                return false;
            }
        }
    }

    /**
     * Copia $origen a $destino en bloques chicos (nunca carga el archivo entero a
     * memoria). Devuelve false ante cualquier problema (no lanza), para que el
     * llamador decida qué hacer.
     */
    protected function copiarPorStream(string $origen, string $destino): bool
    {
        $in = @fopen($origen, 'rb');
        if ($in === false) {
            return false;
        }

        $out = @fopen($destino, 'wb');
        if ($out === false) {
            fclose($in);

            return false;
        }

        $copiado = @stream_copy_to_stream($in, $out);

        fclose($in);
        fclose($out);

        if ($copiado === false) {
            @unlink($destino);

            return false;
        }

        return true;
    }

    /**
     * Borra un archivo previamente guardado con moverArchivoSubidoAPublic().
     * $rutaRelativa es lo que quedó en base (sólo el nombre del archivo); se
     * ignora en silencio si es null o si el archivo ya no existe.
     */
    protected function borrarArchivoPublic(string $destinoDir, ?string $rutaRelativa): void
    {
        if (! $rutaRelativa) {
            return;
        }

        $path = rtrim($destinoDir, '/\\') . DIRECTORY_SEPARATOR . basename($rutaRelativa);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Crea la carpeta de subidas si falta y le deja el .htaccess que impide ejecutar código ahí (ver CarpetaDeSubidas).
     */
    protected function protegerCarpeta(string $dir): void
    {
        CarpetaDeSubidas::proteger($dir);
    }

    /**
     * Extensión con la que guardar el archivo, según su CONTENIDO real (null si el tipo no está permitido). Nunca se usa el nombre
     * ni la extensión que mandó el cliente.
     */
    protected function extensionSegura(UploadedFile $file): ?string
    {
        return CarpetaDeSubidas::extension($file);
    }
}
