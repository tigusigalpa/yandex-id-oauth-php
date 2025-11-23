<?php
namespace Tigusigalpa\YandexID\Exceptions;

class InvalidRequestException extends YandexIdException
{
    public static function missingParameter(string $parameter): self
    {
        return new self(
            "Required parameter '{$parameter}' is missing or empty.",
            0,
            null,
            ['parameter' => $parameter]
        );
    }

    public static function invalidParameter(string $parameter, string $reason): self
    {
        return new self(
            "Parameter '{$parameter}' is invalid: {$reason}",
            0,
            null,
            ['parameter' => $parameter, 'reason' => $reason]
        );
    }
}
