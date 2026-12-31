<?php

namespace Paymenter\Extensions\Others\BloxentTools;

use RuntimeException;

/** Something that is not possible, with the word for the reason. */
class Refused extends RuntimeException
{
    /** @param array<string, string|int> $with */
    public function __construct(public readonly string $why, public readonly array $with = [])
    {
        parent::__construct((string) __("bxtools::t.$why", $with));
    }
}
