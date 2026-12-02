<?php

declare(strict_types=1);

namespace OpenSpout\Writer\Common\Helper;

/**
 * @internal
 */
final class CellHelper
{
    private const int ASCII_UPPERCASE_A = 65;

    /** @var array<int, string> Cache containing the mapping column index => column letters */
    private static array $columnIndexToColumnLettersCache = [];

    /**
     * Returns the column letters (base 26) associated to the base 10 column index.
     * Excel uses A to Z letters for column indexing, where A is the 1st column,
     * Z is the 26th and AA is the 27th.
     * The mapping is zero based: 0 maps to A, 25 to Z and 26 to AA.
     *
     * @param int $columnIndexZeroBased The Excel column index (0, 42, ...)
     *
     * @return string The associated cell index ('A', 'BC', ...)
     */
    public static function getColumnLettersFromColumnIndex(int $columnIndexZeroBased): string
    {
        $originalColumnIndex = $columnIndexZeroBased;

        // Using isset here because it is way faster than array_key_exists...
        if (!isset(self::$columnIndexToColumnLettersCache[$originalColumnIndex])) {
            $columnLetters = '';

            do {
                $modulus = $columnIndexZeroBased % 26;
                $columnLetters = \chr(self::ASCII_UPPERCASE_A + $modulus).$columnLetters;

                // The next digit is also zero based.
                $columnIndexZeroBased = intdiv($columnIndexZeroBased, 26) - 1;
            } while ($columnIndexZeroBased >= 0);

            self::$columnIndexToColumnLettersCache[$originalColumnIndex] = $columnLetters;
        }

        return self::$columnIndexToColumnLettersCache[$originalColumnIndex];
    }
}
