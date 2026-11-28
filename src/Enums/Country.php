<?php

namespace Anpr\LaravelSdk\Enums;

/**
 * Countries with a dedicated detection route.
 *
 * Values match the `country` plate attribute returned by the API.
 */
enum Country: string
{
    case UnitedKingdom = 'uk';
    case Uae           = 'uae';
    case SaudiArabia   = 'saudi_arabia';
    case Qatar         = 'qatar';
    case Kuwait        = 'kuwait';
    case Bahrain       = 'bahrain';
    case Oman          = 'oman';
}
