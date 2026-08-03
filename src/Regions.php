<?php
namespace Mcpuishor\LinodeLaravel;

use Illuminate\Support\LazyCollection;
use Mcpuishor\LinodeLaravel\Exceptions\ResourceNotFoundException;

class Regions extends Resource
{
    protected function endpoint(): string
    {
        return 'regions';
    }

    public function get(string $regionId): ValueObject
    {
        $result = $this->transport->get($this->endpoint() . '/' . $regionId);

        return $result
            ? ValueObject::fromArray($result)
            : throw ResourceNotFoundException::for('Region', $regionId);
    }

    /**
     * Service availability, either for one region or across all of them.
     *
     * @return LazyCollection<int, ValueObject>
     */
    public function availability(?string $regionId = null): LazyCollection
    {
        return $this->paginate(
            $this->endpoint() . ($regionId ? '/' . $regionId : '') . '/availability'
        );
    }
}
