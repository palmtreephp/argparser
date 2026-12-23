<?php

declare(strict_types=1);

namespace Palmtree\ArgParser;

use Palmtree\NameConverter\NameConverterInterface;
use Palmtree\NameConverter\SnakeCaseToCamelCaseNameConverter;

class ArgParser
{
    private NameConverterInterface $nameConverter;
    /** @var array<string, mixed> */
    private array $args;

    /**
     * @param array<string, mixed>|string $args
     */
    public function __construct(array|string $args = [], ?string $primary = '', NameConverterInterface $nameConverter = new SnakeCaseToCamelCaseNameConverter())
    {
        if (\is_string($args)) {
            if (\func_num_args() > 1) {
                $args = [$primary => $args];
            } else {
                $args = [];
            }
        }

        $this->args = $args;

        $this->setNameConverter($nameConverter);
    }

    public function parseSetters(object $object, bool $removeCalled = true): void
    {
        foreach ($this->args as $key => $value) {
            $normalizedKey = $this->nameConverter->normalize($key);

            if ($method = $this->buildSetterMethod($object, $normalizedKey)) {
                $this->callCallable($object, $method, $value);

                if ($removeCalled) {
                    unset($this->args[$key]);
                }
            }
        }
    }

    /**
     * Returns an array of resolved options from the current arguments
     * and given defaults.
     *
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    public function resolveOptions(array $defaults): array
    {
        return array_replace_recursive($defaults, $this->args);
    }

    public function setNameConverter(NameConverterInterface $nameConverter): self
    {
        $this->nameConverter = $nameConverter;

        return $this;
    }

    public function getNameConverter(): NameConverterInterface
    {
        return $this->nameConverter;
    }

    private function buildSetterMethod(object $object, string $key): ?string
    {
        // Setter. e.g setFoo
        $method = 'set' . ucfirst($key);

        if (\is_callable([$object, $method])) {
            return $method;
        }

        // Adder. e.g addFoo
        if (str_ends_with($key, 's')) {
            $method = 'add' . ucfirst(substr($key, 0, -1));

            if (\is_callable([$object, $method])) {
                return $method;
            }
        }

        return null;
    }

    private function callCallable(object $object, string $method, mixed $value): void
    {
        if (\is_array($value)) {
            try {
                $parameter = new \ReflectionParameter([$object, $method], 0);
                if ($parameter->isVariadic()) {
                    $object->$method(...$value);

                    return;
                }
            } catch (\ReflectionException) {
                // do nothing
            }
        }

        $object->$method($value);
    }
}
