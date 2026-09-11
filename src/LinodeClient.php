<?php
namespace Mcpuishor\LinodeLaravel;

use BadMethodCallException;

/**
 * Entry point for the Linode API.
 *
 * The resource methods are deliberately protected: that is what makes
 * LinodeClient::instances() route through __callStatic. Promoting them to
 * public would turn every static call into a "non-static method cannot be
 * called statically" Error.
 *
 * @method static Instances instances()
 * @method static Database  databases()
 * @method static Regions   regions()
 * @method static NodeBalancers nodeBalancers()
 * @method static Firewalls firewalls()
 */
class LinodeClient
{
    public function __construct(
        protected readonly Transport $transport,
    ) {
    }

    public static function make(): static
    {
        return new static(
            app(Transport::class)
        );
    }

    public static function __callStatic(string $name, array $arguments)
    {
        return static::make()->$name(...$arguments);
    }

    public function __call(string $name, array $arguments)
    {
        // Without this guard an unknown method re-enters __call forever and
        // dies with a stack overflow instead of a usable error.
        if (! method_exists($this, $name)) {
            throw new BadMethodCallException(
                sprintf('Call to undefined method %s::%s()', static::class, $name)
            );
        }

        return $this->$name(...$arguments);
    }

    protected function instances(): Instances
    {
        return new Instances($this->transport);
    }

    protected function databases(): Database
    {
        return new Database($this->transport);
    }

    protected function regions(): Regions
    {
        return new Regions($this->transport);
    }

    protected function nodeBalancers(): NodeBalancers
    {
        return new NodeBalancers($this->transport);
    }

    protected function firewalls(): Firewalls
    {
        return new Firewalls($this->transport);
    }
}
