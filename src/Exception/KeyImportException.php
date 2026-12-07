<?php

declare(strict_types=1);

namespace App\Exception;

use InvalidArgumentException;

/**
 * A key list the user pasted can't be read. The message is a translation key,
 * the parameters fill its placeholders.
 */
class KeyImportException extends InvalidArgumentException
{
    /**
     * @param array<string, string|int> $parameters
     */
    public function __construct(string $message, public readonly array $parameters = [])
    {
        parent::__construct($message);
    }
}
