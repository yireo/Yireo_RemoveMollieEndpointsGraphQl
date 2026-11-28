<?php

declare(strict_types=1);

namespace Yireo\RemoveMollieEndpointsGraphQl\Schema;

use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigEditor;
use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigManipulatorInterface;

class SchemaConfigManipulator implements SchemaConfigManipulatorInterface
{
    public function __construct(
        private readonly SchemaConfigEditor $schemaConfigEditor
    ) {
    }

    /**
     * @param array<string, array<string, mixed>> $schemaConfig
     * @return array<string, array<string, mixed>>
     */
    public function manipulate(array $schemaConfig): array
    {
        foreach (array_keys($schemaConfig) as $typeName) {
            if ($this->isMollieName((string)$typeName)) {
                unset($schemaConfig[$typeName]);
            }
        }

        foreach ($schemaConfig as $typeName => $type) {
            foreach ((array)($type['fields'] ?? []) as $fieldName => $field) {
                if ($this->isMollieName((string)$fieldName) || $this->isMollieField((array)$field)) {
                    $schemaConfig = $this->schemaConfigEditor->removeField(
                        $schemaConfig,
                        (string)$typeName,
                        (string)$fieldName
                    );
                }
            }

            if (isset($type['implements']) && is_array($type['implements'])) {
                $schemaConfig[$typeName]['implements'] = array_filter(
                    $type['implements'],
                    fn ($interfaceName) => !$this->isMollieName((string)$interfaceName),
                    ARRAY_FILTER_USE_KEY
                );
            }

            if (isset($type['types']) && is_array($type['types'])) {
                $schemaConfig[$typeName]['types'] = array_values(array_filter(
                    $type['types'],
                    fn ($unionTypeName) => !$this->isMollieName((string)$unionTypeName)
                ));
            }
        }

        return $schemaConfig;
    }

    /**
     * @param array<string, mixed> $field
     */
    private function isMollieField(array $field): bool
    {
        if ($this->isMollieName((string)($field['name'] ?? '')) || $this->hasMollieType($field)) {
            return true;
        }

        if (str_starts_with(ltrim((string)($field['resolver'] ?? ''), '\\'), 'Mollie\\')) {
            return true;
        }

        foreach ((array)($field['arguments'] ?? []) as $argument) {
            if (is_array($argument) && $this->hasMollieType($argument)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $element
     */
    private function hasMollieType(array $element): bool
    {
        return $this->isMollieName((string)($element['type'] ?? ''))
            || $this->isMollieName((string)($element['itemType'] ?? ''));
    }

    private function isMollieName(string $name): bool
    {
        return stripos($name, 'mollie') === 0;
    }
}
