<?php

namespace Atima\PhpEmailLib;

class AtiMessage
{
    private array $to       = [];
    private array $cc       = [];
    private array $bcc      = [];
    private ?string $from       = null;
    private ?string $fromName   = null;
    private ?string $replyTo    = null;
    private ?string $subject    = null;
    private ?string $htmlBody   = null;
    private ?string $textBody   = null;
    private array $attachments  = [];

    public static function create(): self
    {
        return new self();
    }

    // -------------------------------------------------------------------------
    // Destinatários
    // -------------------------------------------------------------------------

    public function to(string|array $address): self
    {
        $this->to = array_merge($this->to, (array) $address);
        return $this;
    }

    public function cc(string|array $address): self
    {
        $this->cc = array_merge($this->cc, (array) $address);
        return $this;
    }

    public function bcc(string|array $address): self
    {
        $this->bcc = array_merge($this->bcc, (array) $address);
        return $this;
    }

    public function from(string $address, ?string $name = null): self
    {
        $this->from     = $address;
        $this->fromName = $name;
        return $this;
    }

    public function replyTo(string $address): self
    {
        $this->replyTo = $address;
        return $this;
    }

    // -------------------------------------------------------------------------
    // Conteúdo
    // -------------------------------------------------------------------------

    public function subject(string $subject): self
    {
        $this->subject = $subject;
        return $this;
    }

    public function html(string $body): self
    {
        $this->htmlBody = $body;
        return $this;
    }

    public function text(string $body): self
    {
        $this->textBody = $body;
        return $this;
    }

    // -------------------------------------------------------------------------
    // Anexos
    // -------------------------------------------------------------------------

    public function attach(string $path, ?string $filename = null, ?string $mime = null): self
    {
        $this->attachments[] = AtiAttachment::fromPath($path, $filename, $mime);
        return $this;
    }

    public function attachData(string $data, string $filename, string $mime = 'application/octet-stream'): self
    {
        $this->attachments[] = AtiAttachment::fromData($data, $filename, $mime);
        return $this;
    }

    public function attachObject(AtiAttachment $attachment): self
    {
        $this->attachments[] = $attachment;
        return $this;
    }

    // -------------------------------------------------------------------------
    // Validação
    // -------------------------------------------------------------------------

    public function validate(): void
    {
        if (empty($this->to)) {
            throw new \InvalidArgumentException('O campo "to" (destinatário) é obrigatório.');
        }

        if (empty($this->subject)) {
            throw new \InvalidArgumentException('O campo "subject" (assunto) é obrigatório.');
        }

        if ($this->htmlBody === null && $this->textBody === null) {
            throw new \InvalidArgumentException('É necessário fornecer ao menos "html" ou "text" para o corpo do e-mail.');
        }
    }

    // -------------------------------------------------------------------------
    // Serialização
    // -------------------------------------------------------------------------

    public function toArray(bool $staging): array
    {
        $payload = [
            'recipients'  => $this->to,
            'subject'     => $this->subject,
            'body'        => $this->htmlBody ?? $this->textBody,
            'staging'     => $staging,
            'attachments' => array_map(fn(AtiAttachment $a) => $a->toArray(), $this->attachments),
        ];

        if ($this->from !== null) {
            $payload['from'] = $this->from;
            if ($this->fromName !== null) {
                $payload['from_name'] = $this->fromName;
            }
        }

        if (! empty($this->cc)) {
            $payload['cc'] = $this->cc;
        }

        if (! empty($this->bcc)) {
            $payload['bcc'] = $this->bcc;
        }

        if ($this->replyTo !== null) {
            $payload['reply_to'] = $this->replyTo;
        }

        if ($this->htmlBody !== null && $this->textBody !== null) {
            $payload['text_body'] = $this->textBody;
        }

        return $payload;
    }
}
