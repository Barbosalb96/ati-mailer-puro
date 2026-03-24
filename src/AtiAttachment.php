<?php

namespace Atima\PhpEmailLib;

class AtiAttachment
{
    private string $filename;
    private string $content;
    private string $mime;

    private function __construct(string $filename, string $content, string $mime)
    {
        $this->filename = $filename;
        $this->content  = $content;
        $this->mime     = $mime;
    }

    /**
     * Cria um anexo a partir de um caminho de arquivo no disco.
     */
    public static function fromPath(string $path, ?string $filename = null, ?string $mime = null): self
    {
        if (! file_exists($path) || ! is_readable($path)) {
            throw new \InvalidArgumentException("Arquivo não encontrado ou sem permissão de leitura: {$path}");
        }

        $content  = file_get_contents($path);
        $filename = $filename ?? basename($path);
        $mime     = $mime ?? (mime_content_type($path) ?: 'application/octet-stream');

        return new self($filename, base64_encode($content), $mime);
    }

    /**
     * Cria um anexo a partir de conteúdo em memória (string binária ou base64).
     */
    public static function fromData(string $data, string $filename, string $mime = 'application/octet-stream'): self
    {
        $decoded = base64_decode($data, strict: true);
        $encoded = ($decoded !== false && base64_encode($decoded) === $data)
            ? $data
            : base64_encode($data);

        return new self($filename, $encoded, $mime);
    }

    public function toArray(): array
    {
        return [
            'filename' => $this->filename,
            'content'  => $this->content,
            'mime'     => $this->mime,
        ];
    }
}
