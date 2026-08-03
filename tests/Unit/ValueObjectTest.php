<?php

use Illuminate\Contracts\Support\Arrayable;
use Mcpuishor\LinodeLaravel\Exceptions\UnknownAttributeException;
use Mcpuishor\LinodeLaravel\ValueObject;

function sample(): ValueObject
{
    return ValueObject::fromArray([
        'id' => 123,
        'label' => 'web-1',
        'specs' => ['vcpus' => 2, 'memory' => 4096],
        'tags' => ['prod', 'web'],
        'image' => null,
    ]);
}

describe('Reading attributes', function () {
    it('reads scalars and navigates nested objects', function () {
        expect(sample()->id)->toBe(123)
            ->and(sample()->label)->toBe('web-1')
            ->and(sample()->specs)->toBeInstanceOf(ValueObject::class)
            ->and(sample()->specs->vcpus)->toBe(2);
    });

    it('leaves lists as plain arrays so they stay iterable', function () {
        expect(sample()->tags)->toBe(['prod', 'web']);
    });

    it('returns a present-but-null attribute as null', function () {
        expect(sample()->image)->toBeNull();
    });
});

describe('Strict mode', function () {
    it('throws on an unknown attribute instead of returning null', function () {
        expect(fn () => sample()->nope)
            ->toThrow(UnknownAttributeException::class, 'Unknown attribute [nope]');
    });

    it('suggests the closest attribute on a likely typo', function () {
        expect(fn () => sample()->lable)
            ->toThrow(UnknownAttributeException::class, 'Did you mean [label]?');
    });

    it('does not guess when nothing is close', function () {
        try {
            sample()->totally_unrelated_thing;
            $this->fail('Expected UnknownAttributeException.');
        } catch (UnknownAttributeException $e) {
            expect($e->getMessage())->not->toContain('Did you mean');
        }
    });

    it('propagates strictness into nested objects', function () {
        expect(fn () => sample()->specs->nope)->toThrow(UnknownAttributeException::class);
    });

    it('can be relaxed with lenient()', function () {
        expect(sample()->lenient()->nope)->toBeNull()
            ->and(sample()->lenient()->specs->nope)->toBeNull();
    });
});

describe('Escape hatches for optional attributes', function () {
    it('supports isset() and the null coalescing operator', function () {
        $vo = sample();

        expect(isset($vo->label))->toBeTrue()
            ->and(isset($vo->nope))->toBeFalse()
            ->and($vo->nope ?? 'fallback')->toBe('fallback');
    });

    it('reports presence with has(), including null values', function () {
        expect(sample()->has('label'))->toBeTrue()
            ->and(sample()->has('image'))->toBeTrue()
            ->and(sample()->has('nope'))->toBeFalse();
    });

    it('reads with a default via get()', function () {
        expect(sample()->get('label'))->toBe('web-1')
            ->and(sample()->get('nope', 'dflt'))->toBe('dflt')
            ->and(sample()->get('nope'))->toBeNull();
    });
});

describe('Serialisation', function () {
    it('encodes to json through json_encode', function () {
        // Previously this emitted {} because the class defined jsonSerialize()
        // without implementing JsonSerializable.
        expect(json_encode(sample()))->toBe(json_encode(sample()->toArray()))
            ->and(json_decode(json_encode(sample()), true))->toHaveKey('label');
    });

    it('encodes to json through toJson and casting to string', function () {
        expect(sample()->toJson())->toBeJson()
            ->and((string) sample())->toBe(sample()->toJson());
    });

    it('implements the Laravel contracts it advertises', function () {
        expect(sample())->toBeInstanceOf(Arrayable::class)
            ->and(sample())->toBeInstanceOf(JsonSerializable::class)
            ->and(sample())->toBeInstanceOf(Countable::class);
    });

    it('counts its attributes', function () {
        expect(sample())->toHaveCount(5);
    });

    it('survives a json round trip', function () {
        expect(ValueObject::fromArray(json_decode(json_encode(sample()), true))->toArray())
            ->toBe(sample()->toArray());
    });
});

describe('Forward compatibility', function () {
    it('passes through fields this package has never heard of', function () {
        $vo = ValueObject::fromArray(['id' => 1, 'brand_new_akamai_field' => 'value']);

        expect($vo->brand_new_akamai_field)->toBe('value');
    });
});
