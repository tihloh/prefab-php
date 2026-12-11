<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI;

/** Validated, bounded image input. No provider URL or remote fetch is accepted. */
final class Image
{
    public const MAX_BYTES = 10 * 1024 * 1024;
    private function __construct(private readonly string $bytes, public readonly string $mimeType) {}

    public static function fromFile(string $path): self
    {
        if ($path === '' || !is_file($path) || !is_readable($path)) throw new \InvalidArgumentException('Image file is not readable.');
        $size = filesize($path);
        if (!is_int($size) || $size < 1 || $size > self::MAX_BYTES) throw new \InvalidArgumentException('Image exceeds the 10 MiB limit or is empty.');
        $bytes = file_get_contents($path);
        if (!is_string($bytes) || strlen($bytes) !== $size) throw new \InvalidArgumentException('Unable to read complete image.');
        return self::fromBytes($bytes);
    }

    public static function fromBytes(string $bytes): self
    {
        if ($bytes === '' || strlen($bytes) > self::MAX_BYTES || !class_exists(\finfo::class)) throw new \InvalidArgumentException('Invalid image data or missing fileinfo extension.');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)) throw new \InvalidArgumentException('Only JPEG, PNG and WebP images are supported.');
        return new self($bytes, $mime);
    }

    public function base64(): string { return base64_encode($this->bytes); }
    public function dataUri(): string { return 'data:'.$this->mimeType.';base64,'.$this->base64(); }
    public function byteLength(): int { return strlen($this->bytes); }
}
