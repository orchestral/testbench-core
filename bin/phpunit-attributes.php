<?php

/**
 * Ensure every PHPUnit docblock annotation in the test suite has an equivalent attribute (and vice versa).
 *
 * PHPUnit 9 only reads annotations, while PHPUnit 10+ reads attributes and only falls back to annotations
 * when a class or method has no PHPUnit attributes at all. Keeping both in sync allows the test suite to
 * run correctly on every supported PHPUnit version.
 *
 * Usage:
 *   php bin/phpunit-attributes.php [--fix] [path ...]
 *
 * Without `--fix`, the script reports mismatches and exits with a non-zero status code.
 * With `--fix`, the script adds the missing attributes (and imports) to declarations without any PHPUnit attribute.
 */
$workingPath = dirname(__DIR__);

require $workingPath.'/vendor/autoload.php';

const PHPUNIT_ATTRIBUTE_NAMESPACE = 'PHPUnit\\Framework\\Attributes\\';

/**
 * PHPUnit annotations without an attribute equivalent (or with a different meaning), which must be migrated manually.
 */
const UNSUPPORTED_ANNOTATIONS = ['coversDefaultClass'];

/**
 * Convert PHPUnit annotations in a docblock to their equivalent attributes.
 *
 * @return array{0: array<int, array{name: string, arguments: array<int, mixed>, annotation: string}>, 1: array<int, string>}
 */
function expected_attributes(string|false $docComment, string $target): array
{
    $attributes = [];
    $errors = [];

    if ($docComment === false) {
        return [$attributes, $errors];
    }

    $lines = preg_split('/\r?\n/', $docComment);

    foreach ($lines as $index => $line) {
        if (! preg_match('/^\s*(?:\/\*\*)?\s*\*?\s*@(?P<name>[A-Za-z_-]+)(?:[ \t]+(?P<value>.*?))?[ \t]*(?:\*\/)?$/', $line, $matches)) {
            continue;
        }

        $name = $matches['name'];
        $value = trim($matches['value'] ?? '');
        $annotation = trim('@'.$name.' '.$value);

        $add = static function (string $attribute, array $arguments = []) use (&$attributes, $annotation) {
            $attributes[] = ['name' => $attribute, 'arguments' => $arguments, 'annotation' => $annotation];
        };

        $classOnly = static function (string $attribute, array $arguments = []) use ($add, $target, &$errors, $annotation) {
            if ($target !== 'class') {
                $errors[] = "`{$annotation}` must be declared on the class: #[{$attribute}] can only target classes.";

                return;
            }

            $add($attribute, $arguments);
        };

        $flag = static fn (string $value): bool => $value !== 'disabled';

        if (in_array($name, UNSUPPORTED_ANNOTATIONS, true)) {
            $errors[] = "`{$annotation}` has no attribute equivalent, migrate it manually.";

            continue;
        }

        match ($name) {
            'test' => $add('Test'),
            'group' => $add('Group', [$value]),
            'ticket' => $add('Ticket', [$value]),
            'testdox' => $add('TestDox', [$value]),
            'small' => $add('Small'),
            'medium' => $add('Medium'),
            'large' => $add('Large'),
            'before' => $add('Before'),
            'after' => $add('After'),
            'beforeClass' => $add('BeforeClass'),
            'afterClass' => $add('AfterClass'),
            'preCondition' => $add('PreCondition'),
            'postCondition' => $add('PostCondition'),
            'doesNotPerformAssertions' => $add('DoesNotPerformAssertions'),
            'runInSeparateProcess' => $add('RunInSeparateProcess'),
            'runTestsInSeparateProcesses' => $add('RunTestsInSeparateProcesses'),
            'preserveGlobalState' => $add('PreserveGlobalState', [$flag($value)]),
            'backupGlobals' => $add('BackupGlobals', [$flag($value)]),
            'backupStaticAttributes' => $add('BackupStaticProperties', [$flag($value)]),
            'coversNothing' => $add('CoversNothing'),
            'covers', 'uses' => (static function () use ($name, $value, $classOnly, &$errors, $annotation) {
                // PHPUnit 10 has no method level attribute, so `@covers Foo::bar` is mapped to `#[CoversClass(Foo::class)]`.
                $subject = ltrim(explode('::', $value, 2)[0], '\\');

                if (class_exists($subject) || trait_exists($subject) || interface_exists($subject)) {
                    $classOnly($name === 'covers' ? 'CoversClass' : 'UsesClass', [$subject]);
                } elseif (! str_contains($value, '::') && function_exists($subject)) {
                    $classOnly($name === 'covers' ? 'CoversFunction' : 'UsesFunction', [$subject]);
                } else {
                    $errors[] = "`{$annotation}` refers to an unknown class or function.";
                }
            })(),
            'dataProvider' => str_contains($value, '::')
                ? $add('DataProviderExternal', explode('::', ltrim($value, '\\'), 2))
                : $add('DataProvider', [$value]),
            'depends' => (static function () use ($value, $add) {
                $parts = preg_split('/\s+/', $value);
                $clone = null;

                if (in_array($parts[0], ['clone', '!clone', 'shallowClone', '!shallowClone'], true)) {
                    $clone = str_starts_with($parts[0], '!') ? null : $parts[0];
                    $parts = array_slice($parts, 1);
                }

                $suffix = match ($clone) {
                    'clone' => 'UsingDeepClone',
                    'shallowClone' => 'UsingShallowClone',
                    default => '',
                };

                $subject = ltrim($parts[0], '\\');

                if (str_ends_with($subject, '::class')) {
                    $add('DependsOnClass'.$suffix, [substr($subject, 0, -7)]);
                } elseif (str_contains($subject, '::')) {
                    $add('DependsExternal'.$suffix, explode('::', $subject, 2));
                } else {
                    $add('Depends'.$suffix, [$subject]);
                }
            })(),
            'requires' => (static function () use ($value, $add, &$errors, $annotation) {
                if (! preg_match('/^(?P<type>\S+)\s+(?P<value>.+)$/', $value, $requires)) {
                    $errors[] = "`{$annotation}` is not a valid requirement.";

                    return;
                }

                $requirement = trim($requires['value']);

                match ($requires['type']) {
                    'PHP' => $add('RequiresPhp', [$requirement]),
                    'PHPUnit' => $add('RequiresPhpunit', [$requirement]),
                    'OS' => $add('RequiresOperatingSystem', [$requirement]),
                    'OSFAMILY' => $add('RequiresOperatingSystemFamily', [$requirement]),
                    'extension' => $add('RequiresPhpExtension', preg_split('/\s+/', $requirement, 2)),
                    'setting' => $add('RequiresSetting', preg_split('/\s+/', $requirement, 2)),
                    'function' => str_contains($requirement, '::')
                        ? $add('RequiresMethod', explode('::', ltrim($requirement, '\\'), 2))
                        : $add('RequiresFunction', [$requirement]),
                    default => $errors[] = "`{$annotation}` is not a supported requirement.",
                };
            })(),
            'testWith' => (static function () use ($lines, $index, $value, $add, &$errors, $annotation) {
                $rows = [$value];

                for ($next = $index + 1; $next < count($lines); $next++) {
                    $row = trim(preg_replace('/^\s*\*(?!\/)/', '', $lines[$next]));

                    if (! str_starts_with($row, '[')) {
                        break;
                    }

                    $rows[] = $row;
                }

                foreach ($rows as $row) {
                    $data = json_decode($row, true);

                    if (! is_array($data)) {
                        $errors[] = "`{$annotation}` contains an invalid data set: {$row}";

                        continue;
                    }

                    $add('TestWith', [$data]);
                }
            })(),
            default => null,
        };
    }

    return [$attributes, $errors];
}

/**
 * Get the PHPUnit attributes declared on a class or method.
 *
 * @return array<int, array{name: string, arguments: array<int, mixed>}>
 */
function declared_attributes(ReflectionClass|ReflectionMethod $reflection): array
{
    $attributes = [];

    foreach ($reflection->getAttributes() as $attribute) {
        if (! str_starts_with($attribute->getName(), PHPUNIT_ATTRIBUTE_NAMESPACE)) {
            continue;
        }

        $attributes[] = [
            'name' => substr($attribute->getName(), strlen(PHPUNIT_ATTRIBUTE_NAMESPACE)),
            'arguments' => array_values($attribute->getArguments()),
        ];
    }

    return $attributes;
}

/**
 * Get a comparable signature for an attribute.
 */
function signature(array $attribute): string
{
    return $attribute['name'].'('.implode(', ', array_map(
        static fn ($argument) => var_export($argument, true),
        $attribute['arguments'],
    )).')';
}

/**
 * Render an attribute as PHP source code.
 */
function render(array $attribute): string
{
    $classArguments = [
        'CoversClass' => [0], 'UsesClass' => [0], 'DataProviderExternal' => [0], 'DependsExternal' => [0],
        'DependsExternalUsingDeepClone' => [0], 'DependsExternalUsingShallowClone' => [0], 'DependsOnClass' => [0],
        'DependsOnClassUsingDeepClone' => [0], 'DependsOnClassUsingShallowClone' => [0], 'RequiresMethod' => [0],
    ];

    $export = static function ($value) use (&$export): string {
        if (is_array($value)) {
            $list = array_is_list($value);

            return '['.implode(', ', array_map(
                static fn ($key, $item) => ($list ? '' : var_export($key, true).' => ').$export($item),
                array_keys($value),
                $value,
            )).']';
        }

        return is_null($value) ? 'null' : var_export($value, true);
    };

    $arguments = array_map(
        static fn ($argument, $index) => in_array($index, $classArguments[$attribute['name']] ?? [], true)
            ? '\\'.$argument.'::class'
            : $export($argument),
        $attribute['arguments'],
        array_keys($attribute['arguments']),
    );

    return '#['.$attribute['name'].(empty($arguments) ? '' : '('.implode(', ', $arguments).')').']';
}

/**
 * Get the classes, traits and interfaces declared in a file.
 *
 * @return array<int, class-string>
 */
function declared_classes(string $file): array
{
    $tokens = PhpToken::tokenize(file_get_contents($file));
    $namespace = '';
    $classes = [];

    foreach ($tokens as $index => $token) {
        if ($token->is(T_NAMESPACE)) {
            $namespace = '';

            for ($next = $index + 1; isset($tokens[$next]) && ! $tokens[$next]->is([';', '{']); $next++) {
                if ($tokens[$next]->is([T_NAME_QUALIFIED, T_STRING])) {
                    $namespace .= $tokens[$next]->text;
                }
            }
        }

        if ($token->is([T_CLASS, T_TRAIT, T_INTERFACE, T_ENUM])) {
            for ($previous = $index - 1; isset($tokens[$previous]) && $tokens[$previous]->is(T_WHITESPACE); $previous--);

            if (isset($tokens[$previous]) && $tokens[$previous]->is([T_NEW, T_DOUBLE_COLON])) {
                continue;
            }

            for ($next = $index + 1; isset($tokens[$next]) && $tokens[$next]->is(T_WHITESPACE); $next++);

            if (isset($tokens[$next]) && $tokens[$next]->is(T_STRING)) {
                $classes[] = ltrim($namespace.'\\'.$tokens[$next]->text, '\\');
            }
        }
    }

    return $classes;
}

/**
 * Compare annotations and attributes on the classes and methods declared in a file.
 *
 * @return array<int, string>
 */
function check(string $file): array
{
    $classes = declared_classes($file);
    $problems = [];

    if (empty($classes)) {
        return $problems;
    }

    $loaded = array_filter($classes, static fn ($class) => class_exists($class, false) || trait_exists($class, false) || interface_exists($class, false));

    if (empty($loaded)) {
        try {
            require_once $file;
        } catch (Throwable $error) {
            return ["{$file}: unable to load file: {$error->getMessage()}"];
        }
    }

    $compare = static function (ReflectionClass|ReflectionMethod $reflection, string $target, string $label) use (&$problems, $file) {
        [$expected, $errors] = expected_attributes($reflection->getDocComment(), $target);
        $line = $reflection->getStartLine();

        foreach ($errors as $error) {
            $problems[] = "{$file}:{$line} {$label}: {$error}";
        }

        $declared = array_map(signature(...), declared_attributes($reflection));

        foreach ($expected as $attribute) {
            $key = array_search(signature($attribute), $declared, true);

            if ($key === false) {
                $problems[] = "{$file}:{$line} {$label}: missing ".render($attribute)." for `{$attribute['annotation']}`.";
            } else {
                unset($declared[$key]);
            }
        }

        foreach ($declared as $signature) {
            $problems[] = "{$file}:{$line} {$label}: #[{$signature}] has no matching docblock annotation.";
        }

        // An attribute without its `use` import resolves to the current namespace and is silently ignored.
        foreach ($reflection->getAttributes() as $attribute) {
            $name = $attribute->getName();

            if (str_contains($name, '\\') && ! str_starts_with($name, PHPUNIT_ATTRIBUTE_NAMESPACE) && ! class_exists($name)) {
                $problems[] = "{$file}:{$line} {$label}: #[{$name}] does not exist, is the attribute imported?";
            }
        }
    };

    foreach ($classes as $class) {
        if (! class_exists($class, false) && ! trait_exists($class, false) && ! interface_exists($class, false)) {
            $problems[] = "{$file}: unable to load {$class}.";

            continue;
        }

        $reflection = new ReflectionClass($class);

        $compare($reflection, 'class', $reflection->getShortName());

        foreach ($reflection->getMethods() as $method) {
            if ($method->getDeclaringClass()->getName() !== $class || $method->getFileName() !== realpath($file)) {
                continue;
            }

            $compare($method, 'method', $reflection->getShortName().'::'.$method->getName().'()');
        }
    }

    return $problems;
}

/**
 * Add missing attributes to declarations without any PHPUnit attribute.
 */
function fix(string $file): bool
{
    $content = file_get_contents($file);
    $tokens = PhpToken::tokenize($content);

    preg_match_all('/^use\s+PHPUnit\\\\Framework\\\\Attributes\\\\(?P<name>\w+)(?:\s+as\s+(?P<alias>\w+))?;/m', $content, $imports, PREG_SET_ORDER);

    $aliases = array_map(static fn ($import) => $import['alias'] ?? $import['name'], $imports);
    $imported = array_map(static fn ($import) => $import['name'], $imports);
    $required = [];
    $output = '';

    foreach ($tokens as $index => $token) {
        $output .= $token->text;

        if (! $token->is(T_DOC_COMMENT)) {
            continue;
        }

        $target = null;
        $existing = '';

        for ($next = $index + 1; isset($tokens[$next]); $next++) {
            $current = $tokens[$next];

            if ($current->is(T_ATTRIBUTE)) {
                for ($depth = 0; isset($tokens[$next]); $next++) {
                    $existing .= $tokens[$next]->text;
                    $depth += match ($tokens[$next]->text) {
                        '#[', '[' => 1,
                        ']' => -1,
                        default => 0,
                    };

                    if ($depth === 0) {
                        break;
                    }
                }

                continue;
            }

            if ($current->is([T_WHITESPACE, T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_ABSTRACT, T_FINAL, T_READONLY])) {
                continue;
            }

            $target = match (true) {
                $current->is(T_FUNCTION) => 'method',
                $current->is([T_CLASS, T_TRAIT, T_INTERFACE, T_ENUM]) => 'class',
                default => null,
            };

            break;
        }

        if (is_null($target)) {
            continue;
        }

        $hasPhpunitAttributes = str_contains($existing, 'PHPUnit\\Framework\\Attributes\\') || array_filter(
            $aliases, static fn ($alias) => preg_match('/(?<![\\\\\w])'.preg_quote($alias, '/').'\b/', $existing) === 1
        );

        [$expected] = expected_attributes($token->text, $target);

        if ($hasPhpunitAttributes || empty($expected)) {
            continue;
        }

        $indent = isset($tokens[$index - 1]) && $tokens[$index - 1]->is(T_WHITESPACE)
            ? substr($tokens[$index - 1]->text, strrpos("\n".$tokens[$index - 1]->text, "\n"))
            : '';

        foreach ($expected as $attribute) {
            $output .= "\n".$indent.render($attribute);
            $required[] = $attribute['name'];
        }
    }

    if ($output === $content) {
        return false;
    }

    $missing = array_values(array_diff(array_unique($required), $imported));

    if (! empty($missing)) {
        $statements = implode('', array_map(static fn ($name) => 'use '.PHPUNIT_ATTRIBUTE_NAMESPACE.$name.";\n", $missing));

        // Only look at the file header, so `use` lines inside strings or heredocs further down are never matched.
        $header = $output;

        foreach (PhpToken::tokenize($output) as $token) {
            if ($token->is([T_CLASS, T_TRAIT, T_INTERFACE, T_ENUM, T_ATTRIBUTE, T_DOC_COMMENT, T_ABSTRACT, T_FINAL, T_READONLY])) {
                $header = substr($output, 0, $token->pos);

                break;
            }
        }

        if (preg_match_all('/^use\s+(?!function\s|const\s)[^;]+;\n/m', $header, $uses, PREG_OFFSET_CAPTURE)) {
            $last = end($uses[0]);
            $offset = $last[1] + strlen($last[0]);
            $output = substr($output, 0, $offset).$statements.substr($output, $offset);
        } elseif (preg_match('/^namespace\s+[^;]+;\n/m', $output, $namespace, PREG_OFFSET_CAPTURE)) {
            $offset = $namespace[0][1] + strlen($namespace[0][0]);
            $output = substr($output, 0, $offset)."\n".rtrim($statements)."\n".substr($output, $offset);
        }
    }

    file_put_contents($file, $output);

    return true;
}

$arguments = array_slice($argv, 1);
$shouldFix = in_array('--fix', $arguments, true);
$paths = array_values(array_diff($arguments, ['--fix'])) ?: [$workingPath.'/tests'];

$files = [];

foreach ($paths as $path) {
    if (is_file($path)) {
        $files[] = $path;

        continue;
    }

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}

sort($files);

if ($shouldFix) {
    foreach ($files as $file) {
        if (fix($file)) {
            echo "Fixed {$file}".PHP_EOL;
        }
    }

    exit(0);
}

$problems = array_merge([], ...array_map(check(...), $files));

if (empty($problems)) {
    echo 'PHPUnit annotations and attributes are in sync.'.PHP_EOL;

    exit(0);
}

foreach ($problems as $problem) {
    echo $problem.PHP_EOL;
}

echo PHP_EOL.count($problems).' problem(s) found.'.PHP_EOL;

exit(1);
