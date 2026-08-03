<?php

namespace Mcpuishor\LinodeLaravel\Exceptions;

/**
 * Thrown when reading an attribute the API response does not contain.
 *
 * This is what turns a typo into a failure instead of a silent null.
 */
class UnknownAttributeException extends LinodeException
{
    /**
     * @param string[] $available The keys the response actually carried.
     */
    public static function for(string $attribute, array $available): self
    {
        $message = sprintf('Unknown attribute [%s] on this Linode response.', $attribute);

        if ($suggestion = self::closestMatch($attribute, $available)) {
            $message .= sprintf(' Did you mean [%s]?', $suggestion);
        }

        $message .= sprintf(
            ' Use has(\'%s\') to test for optional attributes, or lenient() to read missing ones as null.',
            $attribute
        );

        return new self($message);
    }

    /**
     * The nearest available key, when one is close enough to be a likely typo.
     *
     * @param string[] $available
     */
    private static function closestMatch(string $attribute, array $available): ?string
    {
        $best = null;
        $bestDistance = PHP_INT_MAX;

        foreach ($available as $candidate) {
            $distance = levenshtein($attribute, (string) $candidate);

            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = (string) $candidate;
            }
        }

        // Two edits covers the common transpositions ("lable" for "label");
        // beyond a third of the name being wrong it stops being a useful guess.
        return $bestDistance <= max(2, (int) floor(strlen($attribute) / 3))
            ? $best
            : null;
    }
}
