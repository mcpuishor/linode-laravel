<?php
namespace Mcpuishor\LinodeLaravel;

use Countable;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use JsonSerializable;
use Mcpuishor\LinodeLaravel\Exceptions\UnknownAttributeException;
use Stringable;

/**
 * An immutable view over a decoded Linode API response.
 *
 * This is deliberately not a typed DTO. Linode adds fields to its responses
 * continuously, and passing them straight through means callers can read a
 * new field the day it ships rather than waiting on a release of this package.
 *
 * The trade-off a plain array bag usually carries — typos silently reading as
 * null — is handled by strict mode, which is on by default.
 */
final readonly class ValueObject implements Arrayable, Countable, Jsonable, JsonSerializable, Stringable
{
    private array $attributes;

    /**
     * @param bool $strict Throw on unknown attributes rather than returning null.
     */
    public function __construct(array $data, private bool $strict = true)
    {
        $this->attributes = $data;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /**
     * A copy that reads missing attributes as null instead of throwing.
     */
    public function lenient(): self
    {
        return new self($this->attributes, strict: false);
    }

    /**
     * A copy that throws on missing attributes.
     */
    public function strict(): self
    {
        return new self($this->attributes, strict: true);
    }

    public function __get(string $name): mixed
    {
        if (! array_key_exists($name, $this->attributes)) {
            return $this->strict
                ? throw UnknownAttributeException::for($name, array_keys($this->attributes))
                : null;
        }

        $value = $this->attributes[$name];

        // Nested objects stay navigable; lists of objects are left as arrays
        // so callers can iterate them.
        return is_array($value) && $this->isAssoc($value)
            ? new self($value, $this->strict)
            : $value;
    }

    /**
     * Lets isset() and the ?? operator work without tripping strict mode.
     */
    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    /**
     * Whether the response carried this attribute, even if it is null.
     */
    public function has(string $name): bool
    {
        return array_key_exists($name, $this->attributes);
    }

    /**
     * Read an attribute, falling back to a default when it is absent.
     */
    public function get(string $name, mixed $default = null): mixed
    {
        return $this->has($name)
            ? $this->lenient()->{$name}
            : $default;
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    public function toJson($options = 0): string
    {
        return json_encode($this->attributes, $options);
    }

    public function jsonSerialize(): mixed
    {
        return $this->attributes;
    }

    public function count(): int
    {
        return count($this->attributes);
    }

    public function __toString(): string
    {
        return $this->toJson();
    }

    private function isAssoc(array $arr): bool
    {
        return ! array_is_list($arr);
    }
}
