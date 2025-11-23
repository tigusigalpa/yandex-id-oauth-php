<?php
namespace Tigusigalpa\YandexID\Exceptions;

class InvalidStateException extends YandexIdException
{
    public static function create(string $received, string $expected): self
    {
        return new self(
            'Invalid state parameter. Possible CSRF attack.',
            0,
            null,
            ['received' => $received, 'expected' => $expected]
        );
    }
}
