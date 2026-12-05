<?php
/**
 * Subida segura de imágenes: valida tamaño, tipo real (finfo) y contenido
 * (getimagesize), re-codifica con GD (elimina cargas ocultas) y genera la
 * miniatura. Nombres aleatorios: nunca se usa el nombre enviado por el usuario.
 */
final class ManejadorImagenes
{
    private const MAX_LADO = 1400;

    /** @return array{imagen:string, miniatura:string} */
    public function guardar(array $archivo): array
    {
        $cfg = Config::obtener('subida');
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException($this->mensajeError((int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE)));
        }
        if (!is_uploaded_file($archivo['tmp_name'])) {
            throw new InvalidArgumentException('Archivo de subida no válido.');
        }
        if ($archivo['size'] > $cfg['max_bytes']) {
            throw new InvalidArgumentException('La imagen supera el máximo de ' . round($cfg['max_bytes'] / 1048576) . ' MB.');
        }
        return $this->procesar($archivo['tmp_name']);
    }

    /** Separado de guardar() para poder probarlo sin una subida HTTP real. */
    public function procesar(string $ruta): array
    {
        $cfg  = Config::obtener('subida');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($ruta);
        if (!isset($cfg['mimes'][$mime]) || @getimagesize($ruta) === false) {
            throw new InvalidArgumentException('Solo se aceptan imágenes JPG o PNG.');
        }
        $origen = $mime === 'image/png' ? @imagecreatefrompng($ruta) : @imagecreatefromjpeg($ruta);
        if ($origen === false) {
            throw new InvalidArgumentException('No se pudo leer la imagen.');
        }
        $ext    = $cfg['mimes'][$mime];
        $nombre = bin2hex(random_bytes(12)) . '.' . $ext;

        $grande = $this->escalar($origen, self::MAX_LADO);
        $mini   = $this->escalar($origen, (int) $cfg['miniatura_px']);
        $this->escribir($grande, Config::obtener('rutas.uploads') . '/' . $nombre, $ext);
        $this->escribir($mini, Config::obtener('rutas.miniaturas') . '/' . $nombre, $ext);

        return ['imagen' => $nombre, 'miniatura' => $nombre];
    }

    public function eliminar(?string $nombre): void
    {
        if (!$nombre) {
            return;
        }
        $nombre = basename($nombre);
        @unlink(Config::obtener('rutas.uploads') . '/' . $nombre);
        @unlink(Config::obtener('rutas.miniaturas') . '/' . $nombre);
    }

    private function escalar(GdImage $img, int $maxLado): GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $f = min(1, $maxLado / max($w, $h));
        $nw = max(1, (int) round($w * $f));
        $nh = max(1, (int) round($h * $f));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $dst;
    }

    private function escribir(GdImage $img, string $ruta, string $ext): void
    {
        $dir = dirname($ruta);
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new RuntimeException('No existe la carpeta de imágenes.');
        }
        $ok = $ext === 'png' ? imagepng($img, $ruta, 6) : imagejpeg($img, $ruta, 85);
        if (!$ok) {
            throw new RuntimeException('No se pudo guardar la imagen.');
        }
    }

    private function mensajeError(int $codigo): string
    {
        return match ($codigo) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen supera el tamaño permitido.',
            UPLOAD_ERR_NO_FILE => 'Selecciona una imagen.',
            default => 'Error al subir la imagen.',
        };
    }
}
