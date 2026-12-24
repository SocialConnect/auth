<?php
/**
 * SocialConnect project
 * @author: Patsura Dmitry @ovr <talk@dmtry.me>
 */

namespace SocialConnect\Common;

use SocialConnect\Provider\Exception\InvalidResponse;

/**
 * This file intentionally does not declare strict_types: APIs return some values with different scalar types
 * (for example, numeric identifiers) and PHP should convert them to the types of the entity properties.
 */
final class ArrayHydrator
{
    /**
     * Hydration map
     *
     * @var array
     */
    protected readonly array $map;

    /**
     * @param array $map
     */
    public function __construct(array $map)
    {
        $this->map = $map;
    }

    /**
     * @param array $path
     * @param string|callable $keyToOrFn
     * @param array $input
     * @param object $targetObject
     * @return void
     */
    protected function referenceRecursiveHydration(array $path, string|callable $keyToOrFn, array $input, object $targetObject): void
    {
        $keyFrom = array_shift($path);

        if (isset($input[$keyFrom])) {
            if (count($path) === 0) {
                self::hydrationValue($keyToOrFn, $input[$keyFrom], $targetObject);
            } else {
                $this->referenceRecursiveHydration($path, $keyToOrFn, $input[$keyFrom], $targetObject);
            }
        }
    }

    /**
     * @param string|callable $keyToOrFn
     * @param mixed $value
     * @param object $targetObject
     * @throws InvalidResponse
     */
    protected static function hydrationValue(string|callable $keyToOrFn, mixed $value, object $targetObject): void
    {
        if (is_callable($keyToOrFn)) {
            $keyToOrFn($value, $targetObject);

            return;
        }

        // Some APIs return booleans as strings, PHP converts "false" to true
        if (is_string($value) && is_bool($targetObject->{$keyToOrFn} ?? null)) {
            $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        try {
            $targetObject->{$keyToOrFn} = $value;
        } catch (\TypeError $e) {
            throw new InvalidResponse(
                sprintf('API returned unexpected type %s for "%s" field', get_debug_type($value), $keyToOrFn)
            );
        }
    }

    /**
     * Hydrate $targetObject
     *
     * @template T of object
     * @param T $targetObject
     * @param array $input
     * @return T
     */
    public function hydrate(object $targetObject, array $input): object
    {
        foreach ($this->map as $keyFrom => $keyToOrFn) {
            if (strpos($keyFrom, '.')) {
                $this->referenceRecursiveHydration(
                    explode('.', $keyFrom),
                    $keyToOrFn,
                    $input,
                    $targetObject
                );
            } elseif (isset($input[$keyFrom])) {
                self::hydrationValue($keyToOrFn, $input[$keyFrom], $targetObject);
            }
        }

        return $targetObject;
    }
}
