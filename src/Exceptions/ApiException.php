<?php
namespace Tigusigalpa\YandexID\Exceptions;

use Psr\Http\Message\ResponseInterface;

class ApiException extends YandexIdException
{
    protected ?ResponseInterface $response = null;

    public static function fromResponse(?ResponseInterface $response, string $message = null): self
    {
        $status = $response?->getStatusCode() ?? 0;
        $reason = $response?->getReasonPhrase() ?? 'Unknown';
        $body = $response ? (string)$response->getBody() : 'No response body';
        
        $instance = new self(
            $message ?? "API request failed with status {$status}",
            $status,
            null,
            [
                'status' => $status,
                'reason' => $reason,
                'body' => $body
            ]
        );
        $instance->response = $response;
        return $instance;
    }

    public function getResponse(): ?ResponseInterface
    {
        return $this->response;
    }
}
