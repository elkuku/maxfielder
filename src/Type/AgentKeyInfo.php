<?php

declare(strict_types=1);

namespace App\Type;

class AgentKeyInfo
{
    public string $guid;

    public string $name;

    public string $link;

    /**
     * All keys of the portal: at hand and in capsules.
     */
    public int $count;

    /**
     * Keys at hand, null when the export doesn't tell.
     */
    public ?int $atHand = null;

    public string $capsules;
}
