<?php

declare(strict_types=1);

namespace App\Parser;

use App\Parser\Type\KExport;
use App\Parser\Type\MultiExportJson;
use UnexpectedValueException;

/**
 * Finds the export format of a pasted portal list.
 */
class WayPointParser
{
    /**
     * @var list<AbstractParser>
     */
    private readonly array $parsers;

    public function __construct()
    {
        $this->parsers = [new MultiExportJson(), new KExport()];
    }

    /**
     * @param array<mixed> $items
     */
    public function detect(array $items): AbstractParser
    {
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            foreach ($this->parsers as $parser) {
                if ($parser->supports($item)) {
                    return $parser;
                }
            }
        }

        throw new UnexpectedValueException('Unknown format. Paste a KExport or Multi Export (JSON) list.');
    }
}
