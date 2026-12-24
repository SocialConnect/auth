<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry https://github.com/ovr <talk@dmtry.me>
 */
declare(strict_types=1);

namespace SocialConnect\OAuth1;

class Util
{
    public static function urlencodeRFC3986(string|int|float $input): string
    {
        return rawurlencode((string) $input);
    }

    /**
     * Encode all values of the array recursively, keys are preserved as is
     */
    public static function urlencodeArrayRFC3986(array $input): array
    {
        return array_map(
            static fn (array|string|int|float $value): array|string => is_array($value)
                ? self::urlencodeArrayRFC3986($value)
                : self::urlencodeRFC3986($value),
            $input
        );
    }

    /**
     * This decode function isn't taking into consideration the above
     * modifications to the encoding process. However, this method doesn't
     * seem to be used anywhere so leaving it as is.
     *
     * @param string $string
     * @return string
     */
    public static function urldecodeRFC3986(string $string): string
    {
        return urldecode($string);
    }

    /**
     * @param array $params
     * @return string
     */
    public static function buildHttpQuery(array $params): string
    {
        if (!$params) {
            return '';
        }

        $keys   = self::urlencodeArrayRFC3986(array_keys($params));
        $values = self::urlencodeArrayRFC3986(array_values($params));
        $params = array_combine($keys, $values);

        // Parameters are sorted by name, using lexicographical byte value ordering.
        // Ref: Spec: 9.1.1 (1)
        uksort($params, 'strcmp');

        $pairs = [];

        foreach ($params as $parameter => $value) {
            if (is_array($value)) {
                // If two or more parameters share the same name, they are sorted by their value
                // Ref: Spec: 9.1.1 (1)
                // June 12th, 2010 - changed to sort because of issue 164 by hidetaka
                sort($value, SORT_STRING);
                foreach ($value as $duplicate_value) {
                    $pairs[] = $parameter . '=' . $duplicate_value;
                }
            } else {
                $pairs[] = $parameter . '=' . $value;
            }
        }

        // For each parameter, the name is separated from the corresponding value by an '=' character (ASCII code 61)
        // Each name-value pair is separated by an '&' character (ASCII code 38)
        return implode('&', $pairs);
    }
}
