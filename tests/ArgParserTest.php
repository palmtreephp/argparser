<?php

declare(strict_types=1);

namespace Palmtree\ArgParser\Tests;

use PHPUnit\Framework\TestCase;
use Palmtree\ArgParser\ArgParser;
use Palmtree\NameConverter\NameConverterInterface;

class ArgParserTest extends TestCase
{
    public function testConstructorWithArrayArgs(): void
    {
        $args = ['foo' => 'bar', 'baz' => 'qux'];
        new ArgParser($args);

        $this->expectNotToPerformAssertions();
    }

    public function testConstructorWithStringArg(): void
    {
        $args = 'test_value';
        $primary = 'test_key';
        new ArgParser($args, $primary);

        $this->expectNotToPerformAssertions();
    }

    public function testConstructorWithStringArgOnlyOneParameter(): void
    {
        $args = 'test_value';
        new ArgParser($args);

        $this->expectNotToPerformAssertions();
    }

    public function testConstructorWithEmptyArgs(): void
    {
        new ArgParser();

        $this->expectNotToPerformAssertions();
    }

    public function testSetAndGetNameConverter(): void
    {
        $parser = new ArgParser();
        $nameConverter = $this->createMock(NameConverterInterface::class);

        $result = $parser->setNameConverter($nameConverter);

        $this->assertSame($parser, $result);
        $this->assertSame($nameConverter, $parser->getNameConverter());
    }

    public function testResolveOptionsWithDefaults(): void
    {
        $args = ['foo' => 'bar'];
        $defaults = ['foo' => 'default_foo', 'baz' => 'default_baz'];
        $parser = new ArgParser($args);

        $resolved = $parser->resolveOptions($defaults);

        $this->assertEquals(['foo' => 'bar', 'baz' => 'default_baz'], $resolved);
    }

    public function testResolveOptionsWithNestedArrays(): void
    {
        $args = ['config' => ['debug' => true]];
        $defaults = ['config' => ['debug' => false, 'env' => 'prod']];
        $parser = new ArgParser($args);

        $resolved = $parser->resolveOptions($defaults);

        $this->assertEquals(
            ['config' => ['debug' => true, 'env' => 'prod']],
            $resolved
        );
    }

    public function testResolveOptionsEmptyArgs(): void
    {
        $defaults = ['foo' => 'bar', 'baz' => 'qux'];
        $parser = new ArgParser();

        $resolved = $parser->resolveOptions($defaults);

        $this->assertEquals($defaults, $resolved);
    }

    public function testParseSettersWithSimpleSetter(): void
    {
        $object = new class {
            public string $name = '';

            public function setName(string $name): void
            {
                $this->name = $name;
            }
        };

        $args = ['name' => 'John'];
        $parser = new ArgParser($args);
        $parser->parseSetters($object, false);

        $this->assertEquals('John', $object->name);
    }

    public function testParseSettersWithSnakeCaseConversion(): void
    {
        $object = new class {
            public string $firstName = '';

            public function setFirstName(string $firstName): void
            {
                $this->firstName = $firstName;
            }
        };

        $args = ['first_name' => 'Jane'];
        $parser = new ArgParser($args);
        $parser->parseSetters($object, false);

        $this->assertEquals('Jane', $object->firstName);
    }

    public function testParseSettersRemoveCalled(): void
    {
        $object = new class {
            public string $name = '';

            public function setFirstName(string $name): void
            {
                $this->name = $name;
            }
        };

        $args = ['first_name' => 'John', 'other' => 'value'];
        $parser = new ArgParser($args);
        $parser->parseSetters($object, true);

        $this->assertEquals('John', $object->name);
        $this->assertSame(['other' => 'value'], $parser->resolveOptions([]));
    }

    public function testParseSettersWithArrayValue(): void
    {
        $object = new class {
            /** @var array<string> */
            public array $items = [];

            /**
             * @param string ...$items
             */
            public function addItem(string ...$items): void
            {
                $this->items = [...$this->items, ...$items];
            }
        };

        $args = ['items' => ['apple', 'banana', 'orange']];
        $parser = new ArgParser($args);
        $parser->parseSetters($object, false);

        $this->assertEquals(['apple', 'banana', 'orange'], $object->items);
    }

    public function testParseSettersWithAdderMethod(): void
    {
        $object = new class {
            /** @var array<string> */
            public array $tags = [];

            public function addTag(string $tag): void
            {
                $this->tags[] = $tag;
            }
        };

        $args = ['tags' => 'important'];
        $parser = new ArgParser($args);
        $parser->parseSetters($object, false);

        $this->assertEquals(['important'], $object->tags);
    }

    public function testParseSettersWithNoMatchingMethod(): void
    {
        $object = new class {
            public string $name = '';
        };

        $args = ['nonexistent' => 'value'];
        $parser = new ArgParser($args);

        // Should not throw exception
        $parser->parseSetters($object, false);

        $this->expectNotToPerformAssertions();
    }

    public function testParseSettersMultipleMethods(): void
    {
        $object = new class {
            public string $firstName = '';
            public string $lastName = '';

            public function setFirstName(string $firstName): void
            {
                $this->firstName = $firstName;
            }

            public function setLastName(string $lastName): void
            {
                $this->lastName = $lastName;
            }
        };

        $args = ['first_name' => 'John', 'last_name' => 'Doe'];
        $parser = new ArgParser($args);
        $parser->parseSetters($object, false);

        $this->assertEquals('John', $object->firstName);
        $this->assertEquals('Doe', $object->lastName);
    }

    public function testConstructorWithCustomNameConverter(): void
    {
        $nameConverter = $this->createMock(NameConverterInterface::class);
        $parser = new ArgParser([], '', $nameConverter);

        $this->assertSame($nameConverter, $parser->getNameConverter());
    }

    public function testChainableMethods(): void
    {
        $nameConverter = $this->createMock(NameConverterInterface::class);
        $parser = new ArgParser();

        $result = $parser->setNameConverter($nameConverter);

        $this->assertSame($parser, $result);
    }

    public function testParseSettersWithIntValue(): void
    {
        $object = new class {
            public int $count = 0;

            public function setCount(int $count): void
            {
                $this->count = $count;
            }
        };

        $args = ['count' => 42];
        $parser = new ArgParser($args);
        $parser->parseSetters($object, false);

        $this->assertEquals(42, $object->count);
    }

    public function testParseSettersWithBoolValue(): void
    {
        $object = new class {
            public bool $enabled = false;

            public function setEnabled(bool $enabled): void
            {
                $this->enabled = $enabled;
            }
        };

        $args = ['enabled' => true];
        $parser = new ArgParser($args);
        $parser->parseSetters($object, false);

        $this->assertTrue($object->enabled);
    }

    public function testResolveOptionsPreservesArgValues(): void
    {
        $args = ['key1' => 'value1', 'key2' => 'value2'];
        $defaults = ['key3' => 'value3'];
        $parser = new ArgParser($args);

        $resolved = $parser->resolveOptions($defaults);

        $this->assertArrayHasKey('key1', $resolved);
        $this->assertArrayHasKey('key2', $resolved);
        $this->assertArrayHasKey('key3', $resolved);
        $this->assertEquals('value1', $resolved['key1']);
        $this->assertEquals('value2', $resolved['key2']);
        $this->assertEquals('value3', $resolved['key3']);
    }

    public function testParseSettersWithArrayValueNonVariadic(): void
    {
        $object = new class {
            /** @var array<string> */
            public array $items = [];

            public function setItems(array $items): void
            {
                $this->items = $items;
            }
        };

        $args = ['items' => ['apple', 'banana', 'orange']];
        $parser = new ArgParser($args);
        $parser->parseSetters($object, false);

        $this->assertEquals(['apple', 'banana', 'orange'], $object->items);
    }

    public function testParseSettersWithArrayValueAndCallableMethod(): void
    {
        $object = new class {
            /** @var mixed */
            public mixed $data = null;

            public function __call(string $name, array $arguments): void
            {
                $this->data = $arguments;
            }
        };

        $args = ['data' => ['value1', 'value2']];
        $parser = new ArgParser($args);
        $parser->parseSetters($object, false);

        // When using __call, the array is passed as a single argument
        $this->assertEquals([['value1', 'value2']], $object->data);
    }
}
