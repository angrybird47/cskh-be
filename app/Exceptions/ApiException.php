<?php

namespace App\Exceptions;

use App\Support\Constants\ApiErrorCode;
use Exception;

class ApiException extends Exception
{
    public function __construct(
        string $message,
        private readonly string $errorCode = ApiErrorCode::API_ERROR,
        private readonly int $statusCode = 422,
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }
}
