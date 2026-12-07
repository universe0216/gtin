<?php

namespace App\Legacy;

use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

class ResponseException extends RuntimeException implements \CodeIgniter\HTTP\ResponsableInterface
{
    public function __construct(private ResponseInterface $legacyResponse)
    {
        parent::__construct('');
    }

    public function getResponse(): ResponseInterface
    {
        return $this->legacyResponse;
    }
}
