<?php

namespace Atima\PhpEmailLib;

use Atima\PhpEmailLib\Exception\AtiMailException;

class AtiMailer
{
    private string $apiKey;
    private string $endpoint;
    private bool $staging;
    private bool|string $sslCert;
    private int $timeout;

    /**
     * @param array{
     *   key: string,
     *   endpoint: string,
     *   staging?: bool,
     *   ssl_cert?: bool|string,
     *   timeout?: int,
     * } $config
     */
    public function __construct(array $config)
    {
        if (empty($config['key'])) {
            throw new \InvalidArgumentException('A configuração "key" (API key) é obrigatória.');
        }

        if (empty($config['endpoint'])) {
            throw new \InvalidArgumentException('A configuração "endpoint" é obrigatória.');
        }

        $this->apiKey   = $config['key'];
        $this->endpoint = rtrim($config['endpoint'], '/');
        $this->staging  = $config['staging']  ?? true;
        $this->sslCert  = $config['ssl_cert'] ?? true;
        $this->timeout  = $config['timeout']  ?? 30;
    }

    /**
     * Cria uma instância a partir de variáveis de ambiente.
     *
     * Variáveis esperadas:
     *   ATI_EMAIL_KEY, ATI_EMAIL_ENDPOINT, ATI_STAGING, ATI_SSL_CERT, ATI_EMAIL_TIMEOUT
     */
    public static function fromEnv(): self
    {
        return new self([
            'key'      => $_ENV['ATI_EMAIL_KEY']      ?? getenv('ATI_EMAIL_KEY'),
            'endpoint' => $_ENV['ATI_EMAIL_ENDPOINT'] ?? getenv('ATI_EMAIL_ENDPOINT'),
            'staging'  => filter_var($_ENV['ATI_STAGING'] ?? getenv('ATI_STAGING') ?? true, FILTER_VALIDATE_BOOLEAN),
            'ssl_cert' => self::parseSslCert($_ENV['ATI_SSL_CERT'] ?? getenv('ATI_SSL_CERT') ?? true),
            'timeout'  => (int) ($_ENV['ATI_EMAIL_TIMEOUT'] ?? getenv('ATI_EMAIL_TIMEOUT') ?? 30),
        ]);
    }

    // -------------------------------------------------------------------------
    // Envio
    // -------------------------------------------------------------------------

    /**
     * Envia um e-mail e retorna o corpo da resposta da API como array.
     *
     * @throws AtiMailException se a API retornar erro ou houver falha de conexão.
     */
    public function send(AtiMessage $message): array
    {
        $message->validate();

        $payload = json_encode($message->toArray($this->staging));
        $url     = $this->endpoint . '/v2/messages/send';

        [$statusCode, $body] = $this->post($url, $payload);

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new AtiMailException(
                sprintf('[AtiMailer] Falha ao enviar e-mail. Status: %d — %s', $statusCode, $body),
                $statusCode,
                $body,
            );
        }

        return json_decode($body, associative: true) ?? [];
    }

    // -------------------------------------------------------------------------
    // HTTP via cURL
    // -------------------------------------------------------------------------

    /**
     * @return array{int, string} [statusCode, body]
     */
    private function post(string $url, string $jsonBody): array
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        $this->configureSsl($ch);

        $body       = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError  = curl_error($ch);

        curl_close($ch);

        if ($body === false) {
            throw new AtiMailException(
                '[AtiMailer] Erro de conexão com a API: ' . $curlError,
            );
        }

        return [$statusCode, (string) $body];
    }

    private function configureSsl(\CurlHandle $ch): void
    {
        if ($this->sslCert === false) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            return;
        }

        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        if (is_string($this->sslCert) && file_exists($this->sslCert)) {
            curl_setopt($ch, CURLOPT_CAINFO, $this->sslCert);
        }
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private static function parseSslCert(mixed $value): bool|string
    {
        if (is_string($value) && file_exists($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;
    }
}
