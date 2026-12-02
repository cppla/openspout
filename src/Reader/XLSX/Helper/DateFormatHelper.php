<?php

declare(strict_types=1);

namespace OpenSpout\Reader\XLSX\Helper;

/**
 * @internal
 */
final readonly class DateFormatHelper
{
    public const string KEY_GENERAL = 'general';
    public const string KEY_HOUR_12 = '12h';
    public const string KEY_HOUR_24 = '24h';

    /**
     * This map is used to replace Excel format characters by their PHP equivalent.
     * Keys should be ordered from longest to smallest.
     * Mapping between Excel format characters and PHP format characters.
     */
    private const array excelDateFormatToPHPDateFormatMapping = [
        self::KEY_GENERAL => [
            // Time
            'am/pm' => 'A',  // Uppercase Ante meridiem and Post meridiem
            ':mm' => ':i', // Minutes with leading zeros - if preceded by a ":" (otherwise month)
            'mm:' => 'i:', // Minutes with leading zeros - if followed by a ":" (otherwise month)
            'ss' => 's',  // Seconds, with leading zeros
            '.s' => '',   // Ignore (fractional seconds format does not exist in PHP)

            // Date
            'e' => 'Y',  // Full numeric representation of a year, 4 digits
            'yyyy' => 'Y',  // Full numeric representation of a year, 4 digits
            'yy' => 'y',  // Two digit representation of a year
            'mmmmm' => 'M',  // Short textual representation of a month, three letters ("mmmmm" should only contain the 1st letter...)
            'mmmm' => 'F',  // Full textual representation of a month
            'mmm' => 'M',  // Short textual representation of a month, three letters
            'mm' => 'm',  // Numeric representation of a month, with leading zeros
            'm' => 'n',  // Numeric representation of a month, without leading zeros
            'dddd' => 'l',  // Full textual representation of the day of the week
            'ddd' => 'D',  // Textual representation of a day, three letters
            'dd' => 'd',  // Day of the month, 2 digits with leading zeros
            'd' => 'j',  // Day of the month without leading zeros
        ],
        self::KEY_HOUR_12 => [
            'hh' => 'h',  // 12-hour format of an hour without leading zeros
            'h' => 'g',  // 12-hour format of an hour without leading zeros
        ],
        self::KEY_HOUR_24 => [
            'hh' => 'H',  // 24-hour hours with leading zero
            'h' => 'G',  // 24-hour format of an hour without leading zeros
        ],
    ];

    /**
     * Converts the given Excel date format to a format understandable by the PHP date function.
     *
     * @param string $excelDateFormat Excel date format
     *
     * @return string PHP date format (as defined here: http://php.net/manual/en/function.date.php)
     */
    public static function toPHPDateFormat(string $excelDateFormat): string
    {
        // Ignore the locale/currency prefix. A semicolon starts a new format
        // section only when it is outside a quoted or backslash-escaped literal.
        $dateFormat = preg_replace('/^\[\$[^\]]+\]/', '', $excelDateFormat);
        \assert(null !== $dateFormat);
        $parts = preg_split('/("[^"]*"|\\\[a-zA-Z";\\\]|;)/u', $dateFormat, -1, PREG_SPLIT_DELIM_CAPTURE);
        \assert(false !== $parts);
        $sectionEnd = array_search(';', $parts, true);
        if (false !== $sectionEnd) {
            $parts = \array_slice($parts, 0, $sectionEnd);
        }

        // An unquoted AM/PM marker applies to all hours in this section.
        $formatParts = array_filter($parts, static fn (int $i): bool => 0 === $i % 2, ARRAY_FILTER_USE_KEY);
        $hourMapping = self::has12HourFormatMarker(implode(' ', $formatParts)) ? self::KEY_HOUR_12 : self::KEY_HOUR_24;

        foreach ($parts as $i => $part) {
            if (1 === $i % 2) {
                if ('"' === $part[0]) {
                    $characters = preg_split('//u', substr($part, 1, -1), -1, PREG_SPLIT_NO_EMPTY);
                    \assert(false !== $characters);
                    $parts[$i] = [] === $characters ? '' : '\\'.implode('\\', $characters);
                }

                // Backslash-escaped letters, quotes, semicolons and backslashes
                // are already valid literals for DateTime::format().
                continue;
            }

            // An escaped separator such as \: still identifies minutes in hh\:mm.
            $part = strtolower(str_replace('\\', '', $part));
            $part = strtr($part, self::excelDateFormatToPHPDateFormatMapping[self::KEY_GENERAL]);
            $parts[$i] = strtr($part, self::excelDateFormatToPHPDateFormatMapping[$hourMapping]);
        }

        return implode('', $parts);
    }

    /**
     * @param string $excelDateFormat Date format as defined by Excel
     *
     * @return bool Whether the given date format has the 12-hour format marker
     */
    private static function has12HourFormatMarker(string $excelDateFormat): bool
    {
        return false !== stripos($excelDateFormat, 'am/pm');
    }
}
