<?php

declare(strict_types=1);

namespace Bga\GameFramework\Helpers;

/**
 * Minimal stand-in for the framework's Collection, for unit tests only. It implements just the
 * operations the tested rules use, with the same behaviour as the real class: transforming
 * methods return a new collection and keys (item ids) are preserved.
 */
class Collection extends \ArrayObject
{
    public function find(callable $fn): mixed
    {
        foreach ($this as $key => $value) {
            if ($fn($value, $key)) {
                return $value;
            }
        }

        return null;
    }

    public function filter(callable $fn): Collection
    {
        return new Collection(array_filter($this->getArrayCopy(), $fn));
    }

    public function add(mixed $obj, ?int $id = null): Collection
    {
        $items = $this->getArrayCopy();
        $items[$id ?? $obj->id] = $obj;

        return new Collection($items);
    }

    public function merge(Collection $arr): Collection
    {
        return new Collection($this->getArrayCopy() + $arr->getArrayCopy());
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    public function values(): array
    {
        return array_values($this->getArrayCopy());
    }
}
