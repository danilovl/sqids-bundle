<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Support\Factory;

use Danilovl\SqidsBundle\Interfaces\SqidsServiceInterface;
use Danilovl\SqidsBundle\Service\SqidsService;
use Sqids\Sqids;

class SqidsServiceFactory
{
    public const string ALPHABET = 'k3G7QAe51FCsPW92uEOyq4Bg6Sp8YzVTmnU0liwDdHXLajZrfxNhobJIRcMvKt';

    public const int MIN_LENGTH = 10;

    public static function getSqidsService(): SqidsServiceInterface
    {
        $sqids = new Sqids(alphabet: self::ALPHABET, minLength: self::MIN_LENGTH);

        return new SqidsService($sqids);
    }

    /**
     * With the default alphabet plain numeric strings are valid ids: '48' decodes to [40].
     */
    public static function getDefaultSqidsService(): SqidsServiceInterface
    {
        $sqids = new Sqids;

        return new SqidsService($sqids);
    }
}
